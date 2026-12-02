<?php

declare(strict_types=1);

final class PasswordResetController
{
    public static function showForgot(): void
    {
        render('forgot_password', ['title' => 'Mot de passe oublié']);
    }

    public static function forgot(): void
    {
        csrf_check();

        $email = trim(input_string($_POST, 'email'));
        $error = UserValidator::email($email);
        if ($error !== null) {
            http_response_code(422);
            render('forgot_password', ['title' => 'Mot de passe oublié', 'error' => $error, 'oldEmail' => $email]);
            return;
        }

        $user = UserRepository::findByEmail($email);
        if ($user !== null) {
            // Only the hash is stored, like the verification token
            $token = bin2hex(random_bytes(32));
            UserRepository::setResetToken($user->id, hash('sha256', $token));
            if (!Mailer::sendPasswordReset($user->email, $user->username, $token)) {
                // Never tell the client: a different answer would reveal the email exists
                error_log('Password reset email could not be sent');
            }
        }

        // Same answer whether the email exists or not: no account enumeration
        render('message', [
            'title' => 'Vérifie tes emails',
            'message' => 'Si un compte est associé à cette adresse, un lien de réinitialisation valable 1 heure vient d\'y être envoyé.',
        ]);
    }

    public static function showReset(): void
    {
        $token = input_string($_GET, 'token');
        if (self::findUserByToken($token) === null) {
            self::renderInvalidLink();
            return;
        }
        render('reset_password', ['title' => 'Nouveau mot de passe', 'token' => $token]);
    }

    public static function reset(): void
    {
        csrf_check();

        $token = input_string($_POST, 'token');
        $password = input_string($_POST, 'password');
        $confirm = input_string($_POST, 'password_confirm');

        $user = self::findUserByToken($token);
        if ($user === null) {
            self::renderInvalidLink();
            return;
        }

        $errors = array_filter(['password' => UserValidator::password($password)]);
        if ($password !== $confirm) {
            $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }
        if ($errors !== []) {
            http_response_code(422);
            render('reset_password', ['title' => 'Nouveau mot de passe', 'token' => $token, 'errors' => $errors]);
            return;
        }

        // The UPDATE re-checks the token: if two requests race, only one wins
        $updated = UserRepository::resetPassword(hash('sha256', $token), password_hash($password, PASSWORD_DEFAULT));
        if (!$updated) {
            self::renderInvalidLink();
            return;
        }

        // Failed guesses before the reset must not block the new password
        LoginAttemptRepository::clear($user->username, $_SERVER['REMOTE_ADDR']);

        render('message', [
            'title' => 'Mot de passe modifié',
            'message' => 'Ton mot de passe a été modifié, tu peux maintenant te connecter.',
            'link' => '/login',
            'linkLabel' => 'Se connecter',
        ]);
    }

    private static function findUserByToken(string $token): ?User
    {
        if (preg_match('/^[a-f0-9]{64}$/D', $token) !== 1) {
            return null;
        }
        return UserRepository::findByValidResetToken(hash('sha256', $token));
    }

    private static function renderInvalidLink(): void
    {
        http_response_code(400);
        render('message', [
            'title' => 'Lien invalide',
            'message' => 'Ce lien de réinitialisation est invalide, expiré ou a déjà été utilisé.',
            'link' => '/forgot-password',
            'linkLabel' => 'Demander un nouveau lien',
        ]);
    }
}
