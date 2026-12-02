<?php

declare(strict_types=1);

/**
 * Each form posts to its own route: errors are keyed by form, then by field.
 */
final class ProfileController
{
    public static function show(): void
    {
        self::renderProfile(require_login());
    }

    public static function updateUsername(): void
    {
        $user = require_login();
        csrf_check();

        $username = trim(input_string($_POST, 'username'));
        $error = UserValidator::username($username);
        if ($error === null && $username === $user->username) {
            redirect('/profile');
        }
        if ($error === null && UserRepository::findByUsername($username) !== null) {
            $error = 'This username is already taken.';
        }
        if ($error === null && !self::tryUpdateUsername($user->id, $username)) {
            $error = 'This username is already taken.';
        }
        if ($error !== null) {
            self::renderProfile($user, ['username' => ['username' => $error]], ['username' => $username]);
            return;
        }

        flash('success', 'Username updated.');
        redirect('/profile');
    }

    public static function updateEmail(): void
    {
        $user = require_login();
        csrf_check();

        $email = trim(input_string($_POST, 'email'));
        $password = input_string($_POST, 'current_password');

        // The current password is required: otherwise a stolen session could
        // move the account to an attacker's email, then reset the password.
        $errors = array_filter(['email' => UserValidator::email($email)]);
        if (!isset($errors['email']) && $email === $user->email) {
            $errors['email'] = 'This is already your current address.';
        }
        if (!isset($errors['email']) && UserRepository::findByEmail($email) !== null) {
            $errors['email'] = 'This email address is already in use.';
        }
        if (!password_verify($password, $user->passwordHash)) {
            $errors['current_password'] = 'Incorrect password.';
        }
        if ($errors !== []) {
            self::renderProfile($user, ['email' => $errors], ['email' => $email]);
            return;
        }

        $token = bin2hex(random_bytes(32));
        UserRepository::requestEmailChange($user->id, $email, hash('sha256', $token));
        if (!Mailer::sendEmailChange($email, $user->username, $token)) {
            self::renderProfile($user, ['email' => ['email' => 'The confirmation email could not be sent. Try again later.']], ['email' => $email]);
            return;
        }

        flash('success', "A confirmation link has been sent to $email. Your current address stays active in the meantime.");
        redirect('/profile');
    }

    public static function updatePassword(): void
    {
        $user = require_login();
        csrf_check();

        $current = input_string($_POST, 'current_password');
        $password = input_string($_POST, 'password');
        $confirm = input_string($_POST, 'password_confirm');

        $errors = array_filter(['password' => UserValidator::password($password)]);
        if ($password !== $confirm) {
            $errors['password_confirm'] = 'The passwords do not match.';
        }
        if (!password_verify($current, $user->passwordHash)) {
            $errors['current_password'] = 'Incorrect password.';
        }
        if ($errors !== []) {
            self::renderProfile($user, ['password' => $errors]);
            return;
        }

        UserRepository::updatePassword($user->id, password_hash($password, PASSWORD_DEFAULT));
        session_regenerate_id(true);
        flash('success', 'Password updated.');
        redirect('/profile');
    }

    public static function updateNotifications(): void
    {
        $user = require_login();
        csrf_check();

        // An unchecked checkbox is simply absent from $_POST
        $notify = input_string($_POST, 'notify_comments') === '1';
        UserRepository::updateNotifyComments($user->id, $notify);

        flash('success', $notify ? 'Notifications enabled.' : 'Notifications disabled.');
        redirect('/profile');
    }

    private static function tryUpdateUsername(int $id, string $username): bool
    {
        try {
            UserRepository::updateUsername($id, $username);
        } catch (PDOException $e) {
            // Taken by someone else between our check and the UPDATE
            if ($e->getCode() !== AuthController::SQLSTATE_DUPLICATE) {
                throw $e;
            }
            return false;
        }
        return true;
    }

    /**
     * @param array<string, array<string, string>> $errors form => field => message
     * @param array<string, string> $old values to put back in the failed form
     */
    private static function renderProfile(User $user, array $errors = [], array $old = []): void
    {
        render('profile', ['title' => 'My profile', 'user' => $user, 'errors' => $errors, 'old' => $old]);
    }
}
