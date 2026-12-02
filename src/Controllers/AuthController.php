<?php

declare(strict_types=1);

final class AuthController
{
    // SQLSTATE for an integrity constraint violation (here: a UNIQUE key)
    public const SQLSTATE_DUPLICATE = '23000';
    // password_hash('camagru-dummy-password', PASSWORD_DEFAULT): same cost as real hashes
    private const DUMMY_HASH = '$2y$10$H9HZlwr16j5D9V.OvrY8xOEWOBB/JyiV93McKHHx1lr0zsgoyaxnq';

    public static function showRegister(): void
    {
        self::redirectIfLoggedIn();
        render('register', ['title' => 'Inscription']);
    }

    public static function register(): void
    {
        self::redirectIfLoggedIn();
        csrf_check();

        $username = trim(input_string($_POST, 'username'));
        $email = trim(input_string($_POST, 'email'));
        $password = input_string($_POST, 'password');
        $confirm = input_string($_POST, 'password_confirm');
        $old = ['username' => $username, 'email' => $email];

        $errors = UserValidator::registration($username, $email, $password, $confirm);
        if (!isset($errors['username']) && UserRepository::findByUsername($username) !== null) {
            $errors['username'] = 'Ce nom d\'utilisateur est déjà pris.';
        }
        if (!isset($errors['email']) && UserRepository::findByEmail($email) !== null) {
            $errors['email'] = 'Cette adresse email est déjà utilisée.';
        }
        if ($errors !== []) {
            self::renderRegisterForm($errors, $old);
            return;
        }

        // Only the hash is stored: a leaked database does not leak usable links
        $token = bin2hex(random_bytes(32));
        try {
            UserRepository::create($username, $email, password_hash($password, PASSWORD_DEFAULT), hash('sha256', $token));
        } catch (PDOException $e) {
            // Someone registered the same username/email between our checks and the INSERT
            if ($e->getCode() !== self::SQLSTATE_DUPLICATE) {
                throw $e;
            }
            self::renderRegisterForm(['global' => 'Ce nom d\'utilisateur ou cet email est déjà utilisé.'], $old);
            return;
        }

        if (!Mailer::sendVerification($email, $username, $token)) {
            http_response_code(500);
            render('message', [
                'title' => 'Email non envoyé',
                'message' => 'Ton compte est créé mais l\'email de confirmation n\'a pas pu être envoyé. Réessaie plus tard.',
            ]);
            return;
        }

        render('message', [
            'title' => 'Vérifie tes emails',
            'message' => "Un lien de confirmation a été envoyé à $email. Clique dessus pour activer ton compte.",
        ]);
    }

    public static function verify(): void
    {
        $token = input_string($_GET, 'token');
        $user = preg_match('/^[a-f0-9]{64}$/D', $token) === 1
            ? UserRepository::findByVerifyToken(hash('sha256', $token))
            : null;

        if ($user === null) {
            http_response_code(400);
            render('message', [
                'title' => 'Lien invalide',
                'message' => 'Ce lien de confirmation est invalide ou a déjà été utilisé.',
            ]);
            return;
        }

        try {
            UserRepository::confirmEmail($user->id);
        } catch (PDOException $e) {
            // The new email was confirmed by another account in the meantime
            if ($e->getCode() !== self::SQLSTATE_DUPLICATE) {
                throw $e;
            }
            http_response_code(409);
            render('message', [
                'title' => 'Adresse déjà utilisée',
                'message' => 'Cette adresse email est maintenant utilisée par un autre compte.',
            ]);
            return;
        }

        if ($user->pendingEmail !== null) {
            render('message', [
                'title' => 'Email modifié',
                'message' => 'Ta nouvelle adresse email est confirmée.',
                'link' => '/profile',
                'linkLabel' => 'Retour au profil',
            ]);
            return;
        }
        render('message', [
            'title' => 'Compte confirmé',
            'message' => 'Ton adresse email est confirmée, tu peux maintenant te connecter.',
            'link' => '/login',
            'linkLabel' => 'Se connecter',
        ]);
    }

    public static function showResendVerification(): void
    {
        self::redirectIfLoggedIn();
        render('resend_verification', ['title' => 'Renvoyer le lien']);
    }

    public static function resendVerification(): void
    {
        self::redirectIfLoggedIn();
        csrf_check();

        $email = trim(input_string($_POST, 'email'));
        $error = UserValidator::email($email);
        if ($error !== null) {
            http_response_code(422);
            render('resend_verification', ['title' => 'Renvoyer le lien', 'error' => $error, 'oldEmail' => $email]);
            return;
        }

        $user = UserRepository::findByEmail($email);
        if ($user !== null && !$user->isVerified) {
            // A new token replaces the old one: only the latest link works
            $token = bin2hex(random_bytes(32));
            UserRepository::setVerifyToken($user->id, hash('sha256', $token));
            if (!Mailer::sendVerification($user->email, $user->username, $token)) {
                error_log('Verification email could not be resent');
            }
        }

        // Same answer for unknown, unverified and verified emails: no account enumeration
        render('message', [
            'title' => 'Vérifie tes emails',
            'message' => 'Si un compte non confirmé est associé à cette adresse, un nouveau lien de confirmation vient d\'y être envoyé.',
        ]);
    }

    public static function showLogin(): void
    {
        self::redirectIfLoggedIn();
        render('login', ['title' => 'Connexion']);
    }

    public static function login(): void
    {
        self::redirectIfLoggedIn();
        csrf_check();

        $username = trim(input_string($_POST, 'username'));
        $password = input_string($_POST, 'password');

        // A malformed username can't exist: all of them share the '' counter
        $validUsername = UserValidator::username($username) === null ? $username : '';

        if (!LoginAttemptRepository::allow($validUsername, $_SERVER['REMOTE_ADDR'])) {
            // 200 and not 429: Chrome logs every 4xx page in the console
            $message = 'Trop de tentatives. Réessaie dans ' . LoginAttemptRepository::WINDOW_MINUTES . ' minutes.';
            self::renderLoginForm($message, $username, 200);
            return;
        }

        $user = $validUsername !== '' ? UserRepository::findByUsername($validUsername) : null;
        // Always run password_verify, even for an unknown user: otherwise the
        // response time tells an attacker which usernames exist.
        $hash = $user?->passwordHash ?? self::DUMMY_HASH;
        $passwordOk = password_verify($password, $hash);

        if ($user === null || !$passwordOk) {
            self::renderLoginForm('Nom d\'utilisateur ou mot de passe incorrect.', $username, 401);
            return;
        }
        LoginAttemptRepository::clear($validUsername, $_SERVER['REMOTE_ADDR']);
        if (!$user->isVerified) {
            self::renderLoginForm('Confirme ton adresse email avant de te connecter.', $username, 403, true);
            return;
        }

        // New session id on privilege change: prevents session fixation
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->id;
        redirect('/');
    }

    public static function logout(): void
    {
        csrf_check();

        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'],
        ]);
        session_destroy();
        redirect('/');
    }

    private static function redirectIfLoggedIn(): void
    {
        if (current_user() !== null) {
            redirect('/');
        }
    }

    private static function renderRegisterForm(array $errors, array $old): void
    {
        http_response_code(422);
        render('register', ['title' => 'Inscription', 'errors' => $errors, 'old' => $old]);
    }

    private static function renderLoginForm(string $error, string $username, int $status, bool $unverified = false): void
    {
        http_response_code($status);
        render('login', [
            'title' => 'Connexion',
            'error' => $error,
            'oldUsername' => $username,
            'unverified' => $unverified,
        ]);
    }
}
