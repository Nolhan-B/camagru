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
            return 'Le commentaire est vide.';
        }
        if (!mb_check_encoding($content, 'UTF-8')) {
            return 'Le commentaire contient des caractères invalides.';
        }
        if (mb_strlen($content, 'UTF-8') > self::MAX_LENGTH) {
            return 'Le commentaire est trop long (1000 caractères maximum).';
        }
        return null;
    }
}
