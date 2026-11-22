<?php

declare(strict_types=1);

final class UserRepository
{
    private const COLUMNS = 'id, uuid, username, email, password_hash, is_verified, notify_comments';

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

    public static function markVerified(int $id): void
    {
        $stmt = Database::get()->prepare(
            'UPDATE users SET is_verified = TRUE, verify_token = NULL WHERE id = ?',
        );
        $stmt->execute([$id]);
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
