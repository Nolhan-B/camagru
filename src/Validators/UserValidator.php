<?php

declare(strict_types=1);

/**
 * Each method returns an error message, or null when the value is valid.
 */
final class UserValidator
{
    private const PASSWORD_MIN_LENGTH = 8;
    // bcrypt silently ignores everything after 72 bytes
    private const PASSWORD_MAX_BYTES = 72;
    private const EMAIL_MAX_LENGTH = 255;

    public static function username(string $username): ?string
    {
        if (preg_match('/^[A-Za-z0-9_]{3,30}$/D', $username) !== 1) {
            return 'Entre 3 et 30 caractères : lettres, chiffres et _ uniquement.';
        }
        return null;
    }

    public static function email(string $email): ?string
    {
        if (strlen($email) > self::EMAIL_MAX_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return 'Adresse email invalide.';
        }
        return null;
    }

    public static function password(string $password): ?string
    {
        if (strlen($password) < self::PASSWORD_MIN_LENGTH) {
            return 'Le mot de passe doit faire au moins 8 caractères.';
        }
        if (strlen($password) > self::PASSWORD_MAX_BYTES) {
            return 'Le mot de passe est trop long (72 octets maximum).';
        }
        if (
            preg_match('/[A-Z]/', $password) !== 1
            || preg_match('/[a-z]/', $password) !== 1
            || preg_match('/[0-9]/', $password) !== 1
        ) {
            return 'Il faut au moins une majuscule, une minuscule et un chiffre.';
        }
        return null;
    }

    /**
     * @return array<string, string> field name => error message
     */
    public static function registration(string $username, string $email, string $password, string $confirm): array
    {
        $errors = array_filter([
            'username' => self::username($username),
            'email' => self::email($email),
            'password' => self::password($password),
        ]);

        if ($password !== $confirm) {
            $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }
        return $errors;
    }
}
