<?php

declare(strict_types=1);

final class UserController
{
    /**
     * Public profile: never expose the email or other private fields here.
     */
    public static function show(): void
    {
        $uuid = input_string($_GET, 'id');
        $user = is_uuid($uuid) ? UserRepository::findByUuid($uuid) : null;
        if ($user === null) {
            not_found();
        }

        render('user', [
            'title' => $user->username,
            'username' => $user->username,
            'isMe' => current_user()?->id === $user->id,
            'images' => ImageRepository::findByUser($user->id),
            'comments' => CommentRepository::findByUser($user->id),
        ]);
    }
}
