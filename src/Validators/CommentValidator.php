<?php

declare(strict_types=1);

final class CommentValidator
{
    // Matches comments.content VARCHAR(1000), which counts characters, not bytes
    public const MAX_LENGTH = 1000;

    /**
     * $content is expected already trimmed.
     */
    public static function content(string $content): ?string
    {
        if ($content === '') {
            return 'The comment is empty.';
        }
        if (!mb_check_encoding($content, 'UTF-8')) {
            return 'The comment contains invalid characters.';
        }
        if (mb_strlen($content, 'UTF-8') > self::MAX_LENGTH) {
            return 'The comment is too long (1000 characters maximum).';
        }
        return null;
    }
}
