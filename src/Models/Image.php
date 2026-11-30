<?php

declare(strict_types=1);

/**
 * A published image with what the gallery needs to display it.
 */
final class Image
{
    public function __construct(
        public readonly int $id,
        public readonly string $uuid,
        public readonly int $userId,
        public readonly string $authorUuid,
        public readonly string $authorUsername,
        public readonly string $createdAt,
        public readonly int $likeCount,
        public readonly int $commentCount,
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            $row['id'],
            $row['uuid'],
            $row['user_id'],
            $row['author_uuid'],
            $row['author_username'],
            $row['created_at'],
            (int) $row['like_count'],
            (int) $row['comment_count'],
        );
    }

    public function url(): string
    {
        return image_url($this->uuid);
    }
}
