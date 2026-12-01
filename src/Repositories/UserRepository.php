<?php

declare(strict_types=1);

final class UserRepository
{
    private const COLUMNS = 'id, uuid, username, email, password_hash, is_verified, notify_comments, pending_email';

    public static function findById(int $id): ?User
    {
        return self::findOneBy('id', $id);
    }

    public static function findByUuid(string $uuid): ?User
    {
        return self::findOneBy('uuid', $uuid);
    }

    public static function findByUsername(string $username): ?User
    {
        return self::findOneBy('username', $username);
    }

    public static function findByEmail(string $email): ?User
    {
        return self::findOneBy('email', $email);
    }

    public static function findByVerifyToken(string $tokenHash): ?User
    {
        return self::findOneBy('verify_token', $tokenHash);
    }

    public static function create(
        string $username,
        string $email,
        string $passwordHash,
        string $verifyTokenHash,
    ): int {
        $db = Database::get();
        $stmt = $db->prepare(
            'INSERT INTO users (uuid, username, email, password_hash, verify_token) VALUES (?, ?, ?, ?, ?)',
        );
        $stmt->execute([uuid_v4(), $username, $email, $passwordHash, $verifyTokenHash]);

        return (int) $db->lastInsertId();
    }

    /**
     * Confirms the account, and swaps in the pending email if this token
     * came from an email change. Throws a duplicate-key PDOException if the
     * pending email was taken by another account in the meantime.
     */
    public static function confirmEmail(int $id): void
    {
        $stmt = Database::get()->prepare(
            'UPDATE users SET is_verified = TRUE, verify_token = NULL,
                email = COALESCE(pending_email, email), pending_email = NULL
             WHERE id = ?',
        );
        $stmt->execute([$id]);
    }

    public static function setVerifyToken(int $id, string $tokenHash): void
    {
        $stmt = Database::get()->prepare('UPDATE users SET verify_token = ? WHERE id = ?');
        $stmt->execute([$tokenHash, $id]);
    }

    public static function updateUsername(int $id, string $username): void
    {
        $stmt = Database::get()->prepare('UPDATE users SET username = ? WHERE id = ?');
        $stmt->execute([$username, $id]);
    }

    /**
     * The current email stays active until the new one is confirmed via /verify.
     */
    public static function requestEmailChange(int $id, string $pendingEmail, string $verifyTokenHash): void
    {
        $stmt = Database::get()->prepare(
            'UPDATE users SET pending_email = ?, verify_token = ? WHERE id = ?',
        );
        $stmt->execute([$pendingEmail, $verifyTokenHash, $id]);
    }

    /**
     * Also invalidates any pending reset link: it was issued for the old password.
     */
    public static function updatePassword(int $id, string $passwordHash): void
    {
        $stmt = Database::get()->prepare(
            'UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?',
        );
        $stmt->execute([$passwordHash, $id]);
    }

    public static function updateNotifyComments(int $id, bool $notify): void
    {
        $stmt = Database::get()->prepare('UPDATE users SET notify_comments = ? WHERE id = ?');
        $stmt->execute([$notify ? 1 : 0, $id]);
    }

    /**
     * Expiry is computed by the database (NOW()), so PHP and MariaDB
     * timezones can never disagree.
     */
    public static function setResetToken(int $id, string $tokenHash): void
    {
        $stmt = Database::get()->prepare(
            'UPDATE users SET reset_token = ?, reset_expires = NOW() + INTERVAL 1 HOUR WHERE id = ?',
        );
        $stmt->execute([$tokenHash, $id]);
    }

    public static function findByValidResetToken(string $tokenHash): ?User
    {
        $stmt = Database::get()->prepare(
            'SELECT ' . self::COLUMNS . ' FROM users WHERE reset_token = ? AND reset_expires > NOW() LIMIT 1',
        );
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch();

        return $row ? User::fromRow($row) : null;
    }

    /**
     * Returns false if the token is unknown, expired or already used.
     */
    public static function resetPassword(string $tokenHash, string $passwordHash): bool
    {
        $stmt = Database::get()->prepare(
            'UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL
             WHERE reset_token = ? AND reset_expires > NOW()',
        );
        $stmt->execute([$passwordHash, $tokenHash]);

        return $stmt->rowCount() === 1;
    }

    /**
     * $column is never user input: only the hardcoded names above are passed.
     */
    private static function findOneBy(string $column, string|int $value): ?User
    {
        $stmt = Database::get()->prepare(
            'SELECT ' . self::COLUMNS . " FROM users WHERE $column = ? LIMIT 1",
        );
        $stmt->execute([$value]);
        $row = $stmt->fetch();

        return $row ? User::fromRow($row) : null;
    }
}
