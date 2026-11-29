<?php

declare(strict_types=1);

final class User
{
    public function __construct(
        public readonly int $id,
        public readonly string $uuid,
        public readonly string $username,
        public readonly string $email,
        public readonly string $passwordHash,
        public readonly bool $isVerified,
        public readonly bool $notifyComments,
        public readonly ?string $pendingEmail,
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            $row['id'],
            $row['uuid'],
            $row['username'],
            $row['email'],
            $row['password_hash'],
            (bool) $row['is_verified'],
            (bool) $row['notify_comments'],
            $row['pending_email'],
        );
    }
}
