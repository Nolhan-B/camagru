<?php

declare(strict_types=1);

/**
 * Login rate limit: failed attempts are counted over a sliding window, per
 * username + IP (guessing one account) and per IP (one password on many
 * accounts). Never per username alone: anyone could then lock someone out.
 */
final class LoginAttemptRepository
{
    public const MAX_PER_ACCOUNT = 5;
    public const MAX_PER_IP = 30;
    public const WINDOW_MINUTES = 15;

    /**
     * Records an attempt BEFORE the password is checked, so that parallel
     * requests can't all pass the check at once. Returns false if the limit is
     * reached; that attempt is then not kept, so retrying does not extend the wait.
     */
    public static function allow(string $username, string $ip): bool
    {
        $db = Database::get();
        $db->exec('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL ' . self::WINDOW_MINUTES . ' MINUTE');

        $insert = $db->prepare('INSERT INTO login_attempts (username, ip) VALUES (?, ?)');
        $insert->execute([$username, $ip]);
        $id = (int) $db->lastInsertId();

        $count = $db->prepare(
            'SELECT COUNT(*) AS by_ip, COALESCE(SUM(username = ?), 0) AS by_account
             FROM login_attempts WHERE ip = ? AND id <= ?',
        );
        $count->execute([$username, $ip, $id]);
        $row = $count->fetch();

        if ((int) $row['by_account'] <= self::MAX_PER_ACCOUNT && (int) $row['by_ip'] <= self::MAX_PER_IP) {
            return true;
        }
        $db->prepare('DELETE FROM login_attempts WHERE id = ?')->execute([$id]);

        return false;
    }

    /**
     * After a correct password or a password reset.
     */
    public static function clear(string $username, string $ip): void
    {
        $stmt = Database::get()->prepare('DELETE FROM login_attempts WHERE username = ? AND ip = ?');
        $stmt->execute([$username, $ip]);
    }
}
