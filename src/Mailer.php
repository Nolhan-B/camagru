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
        // APP_URL comes from .env: never build links from the Host header,
        // an attacker could forge it and get a link to his own domain.
        $link = rtrim((string) getenv('APP_URL'), '/') . '/verify?token=' . $token;
        $body = "Bonjour $username,\n\n"
            . "Merci pour ton inscription sur Camagru. Confirme ton adresse email en ouvrant ce lien :\n\n"
            . "$link\n\n"
            . "Si tu n'es pas à l'origine de cette inscription, ignore cet email.\n";

        return self::send($to, 'Confirme ton compte Camagru', $body);
    }
}
