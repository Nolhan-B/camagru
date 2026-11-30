<?php

declare(strict_types=1);

final class CommentRepository
{
    private const SELECT = 'SELECT c.uuid, c.content, c.created_at,
            u.uuid AS author_uuid, u.username AS author_username, i.uuid AS image_uuid
        FROM comments c
        JOIN users u ON u.id = c.user_id
        JOIN images i ON i.id = c.image_id';

    /**
     * Oldest first, like a conversation.
     *
     * @return Comment[]
     */
    public static function findByImage(int $imageId): array
    {
        $stmt = Database::get()->prepare(self::SELECT . ' WHERE c.image_id = ? ORDER BY c.created_at, c.id');
        $stmt->execute([$imageId]);

        return array_map([Comment::class, 'fromRow'], $stmt->fetchAll());
    }

    /**
     * Newest first.
     *
     * @return Comment[]
     */
    public static function findByUser(int $userId): array
    {
        $stmt = Database::get()->prepare(self::SELECT . ' WHERE c.user_id = ? ORDER BY c.created_at DESC, c.id DESC');
        $stmt->execute([$userId]);

        return array_map([Comment::class, 'fromRow'], $stmt->fetchAll());
    }

    public static function create(int $imageId, int $userId, string $content): void
    {
        $stmt = Database::get()->prepare(
            'INSERT INTO comments (uuid, image_id, user_id, content) VALUES (?, ?, ?, ?)',
        );
        $stmt->execute([uuid_v4(), $imageId, $userId, $content]);
    }
}
