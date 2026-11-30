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
        $body = "Bonjour $username,\n\n"
            . "Merci pour ton inscription sur Camagru. Confirme ton adresse email en ouvrant ce lien :\n\n"
            . "$link\n\n"
            . "Si tu n'es pas à l'origine de cette inscription, ignore cet email.\n";

        return self::send($to, 'Confirme ton compte Camagru', $body);
    }

    public static function sendEmailChange(string $to, string $username, string $token): bool
    {
        $link = self::url('/verify?token=' . $token);
        $body = "Bonjour $username,\n\n"
            . "Tu as demandé à utiliser cette adresse pour ton compte Camagru. Confirme-la en ouvrant ce lien :\n\n"
            . "$link\n\n"
            . "Tant que tu ne l'as pas confirmée, ton ancienne adresse reste active.\n"
            . "Si tu n'es pas à l'origine de cette demande, ignore cet email.\n";

        return self::send($to, 'Confirme ta nouvelle adresse email', $body);
    }

    public static function sendPasswordReset(string $to, string $username, string $token): bool
    {
        $link = self::url('/reset-password?token=' . $token);
        $body = "Bonjour $username,\n\n"
            . "Tu as demandé à réinitialiser ton mot de passe Camagru. Ouvre ce lien pour en choisir un nouveau :\n\n"
            . "$link\n\n"
            . "Ce lien est valable 1 heure et ne peut servir qu'une fois.\n"
            . "Si tu n'es pas à l'origine de cette demande, ignore cet email : ton mot de passe ne change pas.\n";

        return self::send($to, 'Réinitialise ton mot de passe Camagru', $body);
    }

    public static function sendCommentNotification(
        string $to,
        string $username,
        string $commenter,
        string $comment,
        string $imageUuid,
    ): bool {
        $link = self::url('/image?id=' . $imageUuid);
        $body = "Bonjour $username,\n\n"
            . "$commenter a commenté une de tes photos :\n\n"
            . "« $comment »\n\n"
            . "Voir la photo : $link\n\n"
            . "Tu peux désactiver ces notifications depuis ton profil : " . self::url('/profile') . "\n";

        return self::send($to, 'Nouveau commentaire sur ta photo', $body);
    }

    // APP_URL comes from .env: never build links from the Host header,
    // an attacker could forge it and get a link to his own domain.
    private static function url(string $path): string
    {
        return rtrim((string) getenv('APP_URL'), '/') . $path;
    }
}
