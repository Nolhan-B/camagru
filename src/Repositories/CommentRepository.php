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

    /**
     * The $limit latest comments of each image, in one query, each list in
     * chronological order (oldest of the selection first).
     *
     * @param int[] $imageIds
     * @return array<int, Comment[]> image id => comments
     */
    public static function latestByImages(array $imageIds, int $limit): array
    {
        if ($imageIds === []) {
            return [];
        }
        $placeholders = implode(', ', array_fill(0, count($imageIds), '?'));
        $stmt = Database::get()->prepare(
            "SELECT * FROM (
                SELECT c.image_id, c.id, c.uuid, c.content, c.created_at,
                    u.uuid AS author_uuid, u.username AS author_username, i.uuid AS image_uuid,
                    ROW_NUMBER() OVER (PARTITION BY c.image_id ORDER BY c.created_at DESC, c.id DESC) AS rank_in_image
                FROM comments c
                JOIN users u ON u.id = c.user_id
                JOIN images i ON i.id = c.image_id
                WHERE c.image_id IN ($placeholders)
            ) latest
            WHERE rank_in_image <= ?
            ORDER BY created_at, id",
        );
        $stmt->execute([...$imageIds, $limit]);

        $byImage = [];
        foreach ($stmt->fetchAll() as $row) {
            $byImage[(int) $row['image_id']][] = Comment::fromRow($row);
        }
        return $byImage;
    }

    public static function create(int $imageId, int $userId, string $content): void
    {
        $stmt = Database::get()->prepare(
            'INSERT INTO comments (uuid, image_id, user_id, content) VALUES (?, ?, ?, ?)',
        );
        $stmt->execute([uuid_v4(), $imageId, $userId, $content]);
    }
}
