<?php

declare(strict_types=1);

final class Comment
{
    public function __construct(
        public readonly string $uuid,
        public readonly string $content,
        public readonly string $createdAt,
        public readonly string $authorUuid,
        public readonly string $authorUsername,
        public readonly string $imageUuid,
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            $row['uuid'],
            $row['content'],
            $row['created_at'],
            $row['author_uuid'],
            $row['author_username'],
            $row['image_uuid'],
        );
    }
}
