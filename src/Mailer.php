<?php

declare(strict_types=1);

final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        // Non-ASCII subjects must be encoded (RFC 2047), otherwise accents break
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = [
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=UTF-8',
        ];

        return mail($to, $encodedSubject, $body, $headers);
    }

    public static function sendVerification(string $to, string $username, string $token): bool
    {
        $link = self::url('/verify?token=' . $token);
        $body = "Hello $username,\n\n"
            . "Thanks for signing up to Camagru. Confirm your email address by opening this link:\n\n"
            . "$link\n\n"
            . "If you did not sign up, ignore this email.\n";

        return self::send($to, 'Confirm your Camagru account', $body);
    }

    public static function sendEmailChange(string $to, string $username, string $token): bool
    {
        $link = self::url('/verify?token=' . $token);
        $body = "Hello $username,\n\n"
            . "You asked to use this address for your Camagru account. Confirm it by opening this link:\n\n"
            . "$link\n\n"
            . "Until you confirm it, your old address stays active.\n"
            . "If you did not request this, ignore this email.\n";

        return self::send($to, 'Confirm your new email address', $body);
    }

    public static function sendPasswordReset(string $to, string $username, string $token): bool
    {
        $link = self::url('/reset-password?token=' . $token);
        $body = "Hello $username,\n\n"
            . "You asked to reset your Camagru password. Open this link to choose a new one:\n\n"
            . "$link\n\n"
            . "This link is valid for 1 hour and can only be used once.\n"
            . "If you did not request this, ignore this email: your password will not change.\n";

        return self::send($to, 'Reset your Camagru password', $body);
    }

    public static function sendCommentNotification(
        string $to,
        string $username,
        string $commenter,
        string $comment,
        string $imageUuid,
    ): bool {
        $link = self::url('/image?id=' . $imageUuid);
        $body = "Hello $username,\n\n"
            . "$commenter commented on one of your photos:\n\n"
            . "\"$comment\"\n\n"
            . "View the photo: $link\n\n"
            . "You can turn off these notifications in your profile: " . self::url('/profile') . "\n";

        return self::send($to, 'New comment on your photo', $body);
    }

    public static function sendLikeNotification(string $to, string $username, string $liker, string $imageUuid): bool
    {
        $body = "Hello $username,\n\n"
            . "$liker likes one of your photos.\n\n"
            . 'View the photo: ' . self::url('/image?id=' . $imageUuid) . "\n\n"
            . 'You can turn off these notifications in your profile: ' . self::url('/profile') . "\n";

        return self::send($to, 'New like on your photo', $body);
    }

    private static function url(string $path): string
    {
        return absolute_url($path);
    }
}
