<?php

declare(strict_types=1);

final class AuthController
{
    // Refused forms and dead links are answered with a 200 page showing the
    // error, in every controller: Chrome logs any 4xx page as a console error,
    // which the subject forbids. Real anomalies keep their status (404, CSRF 403).

    // SQLSTATE for an integrity constraint violation (here: a UNIQUE key)
    public const SQLSTATE_DUPLICATE = '23000';
    // password_hash('camagru-dummy-password', PASSWORD_DEFAULT): same cost as real hashes
    private const DUMMY_HASH = '$2y$10$H9HZlwr16j5D9V.OvrY8xOEWOBB/JyiV93McKHHx1lr0zsgoyaxnq';

    public static function showRegister(): void
    {
        self::redirectIfLoggedIn();
        render('register', ['title' => 'Sign up']);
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
            $errors['username'] = 'This username is already taken.';
        }
        if (!isset($errors['email']) && UserRepository::findByEmail($email) !== null) {
            $errors['email'] = 'This email address is already in use.';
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
            self::renderRegisterForm(['global' => 'This username or email is already in use.'], $old);
            return;
        }

        if (!Mailer::sendVerification($email, $username, $token)) {
            http_response_code(500);
            render('message', [
                'title' => 'Email not sent',
                'message' => 'Your account was created but the confirmation email could not be sent. Try again later.',
            ]);
            return;
        }

        render('message', [
            'title' => 'Check your emails',
            'message' => "A confirmation link has been sent to $email. Click it to activate your account.",
        ]);
    }

    public static function verify(): void
    {
        $token = input_string($_GET, 'token');
        $user = preg_match('/^[a-f0-9]{64}$/D', $token) === 1
            ? UserRepository::findByVerifyToken(hash('sha256', $token))
            : null;

        if ($user === null) {
            render('message', [
                'title' => 'Invalid link',
                'message' => 'This confirmation link is invalid or has already been used.',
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
            render('message', [
                'title' => 'Address already in use',
                'message' => 'This email address is now used by another account.',
            ]);
            return;
        }

        if ($user->pendingEmail !== null) {
            render('message', [
                'title' => 'Email updated',
                'message' => 'Your new email address is confirmed.',
                'link' => '/profile',
                'linkLabel' => 'Back to profile',
            ]);
            return;
        }
        render('message', [
            'title' => 'Account confirmed',
            'message' => 'Your email address is confirmed, you can now log in.',
            'link' => '/login',
            'linkLabel' => 'Log in',
        ]);
    }

    public static function showResendVerification(): void
    {
        self::redirectIfLoggedIn();
        render('resend_verification', ['title' => 'Resend the link']);
    }

    public static function resendVerification(): void
    {
        self::redirectIfLoggedIn();
        csrf_check();

        $email = trim(input_string($_POST, 'email'));
        $error = UserValidator::email($email);
        if ($error !== null) {
            render('resend_verification', ['title' => 'Resend the link', 'error' => $error, 'oldEmail' => $email]);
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
            'title' => 'Check your emails',
            'message' => 'If an unconfirmed account uses this address, a new confirmation link has just been sent to it.',
        ]);
    }

    public static function showLogin(): void
    {
        self::redirectIfLoggedIn();
        render('login', ['title' => 'Log in']);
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
            $message = 'Too many attempts. Try again in ' . LoginAttemptRepository::WINDOW_MINUTES . ' minutes.';
            self::renderLoginForm($message, $username);
            return;
        }

        $user = $validUsername !== '' ? UserRepository::findByUsername($validUsername) : null;
        // Always run password_verify, even for an unknown user: otherwise the
        // response time tells an attacker which usernames exist.
        $hash = $user?->passwordHash ?? self::DUMMY_HASH;
        $passwordOk = password_verify($password, $hash);

        if ($user === null || !$passwordOk) {
            self::renderLoginForm('Incorrect username or password.', $username);
            return;
        }
        LoginAttemptRepository::clear($validUsername, $_SERVER['REMOTE_ADDR']);
        if (!$user->isVerified) {
            self::renderLoginForm('Confirm your email address before logging in.', $username, true);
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
        render('register', ['title' => 'Sign up', 'errors' => $errors, 'old' => $old]);
    }

    private static function renderLoginForm(string $error, string $username, bool $unverified = false): void
    {
        render('login', [
            'title' => 'Log in',
            'error' => $error,
            'oldUsername' => $username,
            'unverified' => $unverified,
        ]);
    }
}
