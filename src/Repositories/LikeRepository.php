<?php

declare(strict_types=1);

final class LikeRepository
{
    public static function exists(int $userId, int $imageId): bool
    {
        $stmt = Database::get()->prepare('SELECT 1 FROM likes WHERE user_id = ? AND image_id = ?');
        $stmt->execute([$userId, $imageId]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Likes the image, or removes the like if it was already there.
     * Returns true if the image is now liked.
     */
    public static function toggle(int $userId, int $imageId): bool
    {
        $db = Database::get();
        $delete = $db->prepare('DELETE FROM likes WHERE user_id = ? AND image_id = ?');
        $delete->execute([$userId, $imageId]);
        if ($delete->rowCount() > 0) {
            return false;
        }

        // IGNORE: a double click racing with itself must not crash on the primary key
        $insert = $db->prepare('INSERT IGNORE INTO likes (uuid, user_id, image_id) VALUES (?, ?, ?)');
        $insert->execute([uuid_v4(), $userId, $imageId]);

        return true;
    }

    /**
     * Which of these images the user liked, in one query (no N+1 on the feed).
     *
     * @param int[] $imageIds
     * @return array<int, true> image id => true
     */
    public static function likedAmong(int $userId, array $imageIds): array
    {
        if ($imageIds === []) {
            return [];
        }
        $placeholders = implode(', ', array_fill(0, count($imageIds), '?'));
        $stmt = Database::get()->prepare(
            "SELECT image_id FROM likes WHERE user_id = ? AND image_id IN ($placeholders)",
        );
        $stmt->execute([$userId, ...$imageIds]);

        return array_fill_keys(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)), true);
    }
}
