<?php

declare(strict_types=1);

final class AuthController
{
    // SQLSTATE for an integrity constraint violation (here: a UNIQUE key)
    private const SQLSTATE_DUPLICATE = '23000';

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

        UserRepository::markVerified($user->id);
        render('message', [
            'title' => 'Compte confirmé',
            'message' => 'Ton adresse email est confirmée, tu peux maintenant te connecter.',
            'link' => '/login',
            'linkLabel' => 'Se connecter',
        ]);
    }

    private static function redirectIfLoggedIn(): void
    {
        if (isset($_SESSION['user_id'])) {
            redirect('/');
        }
    }

    private static function renderRegisterForm(array $errors, array $old): void
    {
        http_response_code(422);
        render('register', ['title' => 'Inscription', 'errors' => $errors, 'old' => $old]);
    }
}
