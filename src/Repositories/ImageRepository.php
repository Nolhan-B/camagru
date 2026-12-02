<?php

declare(strict_types=1);

final class ImageRepository
{
    private const SELECT = 'SELECT i.id, i.uuid, i.user_id, i.created_at,
            u.uuid AS author_uuid, u.username AS author_username,
            (SELECT COUNT(*) FROM likes l WHERE l.image_id = i.id) AS like_count,
            (SELECT COUNT(*) FROM comments c WHERE c.image_id = i.id) AS comment_count
        FROM images i
        JOIN users u ON u.id = i.user_id';

    /**
     * Newest first; id breaks ties between images created in the same second.
     *
     * @return Image[]
     */
    public static function findPage(int $limit, int $offset): array
    {
        // Native prepared statements (no emulation): LIMIT/OFFSET get real integers
        $stmt = Database::get()->prepare(self::SELECT . ' ORDER BY i.created_at DESC, i.id DESC LIMIT ? OFFSET ?');
        $stmt->execute([$limit, $offset]);

        return array_map([Image::class, 'fromRow'], $stmt->fetchAll());
    }

    public static function countAll(): int
    {
        return (int) Database::get()->query('SELECT COUNT(*) FROM images')->fetchColumn();
    }

    /**
     * @return Image[]
     */
    public static function findByUser(int $userId): array
    {
        $stmt = Database::get()->prepare(self::SELECT . ' WHERE i.user_id = ? ORDER BY i.created_at DESC, i.id DESC');
        $stmt->execute([$userId]);

        return array_map([Image::class, 'fromRow'], $stmt->fetchAll());
    }

    /**
     * $uuid must already be a valid UUID (see is_uuid()).
     */
    public static function findByUuid(string $uuid): ?Image
    {
        $stmt = Database::get()->prepare(self::SELECT . ' WHERE i.uuid = ? LIMIT 1');
        $stmt->execute([$uuid]);
        $row = $stmt->fetch();

        return $row ? Image::fromRow($row) : null;
    }

    public static function create(string $uuid, int $userId): int
    {
        $db = Database::get();
        $stmt = $db->prepare('INSERT INTO images (uuid, user_id) VALUES (?, ?)');
        $stmt->execute([$uuid, $userId]);

        return (int) $db->lastInsertId();
    }

    /**
     * Deletes the image only if it belongs to the user: ownership is checked by
     * the query itself. Likes and comments go with it (ON DELETE CASCADE).
     */
    public static function deleteOwned(string $uuid, int $userId): bool
    {
        $stmt = Database::get()->prepare('DELETE FROM images WHERE uuid = ? AND user_id = ?');
        $stmt->execute([$uuid, $userId]);

        return $stmt->rowCount() === 1;
    }
}
