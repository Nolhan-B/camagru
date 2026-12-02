<?php

declare(strict_types=1);

final class EditorController
{
    // Whitelist: public/overlays/<key>.png => label
    private const OVERLAYS = [
        'frame' => 'Frame',
        'cat' => 'Cat',
        'sunglasses' => 'Sunglasses',
        'crown' => 'Crown',
        'hearts' => 'Hearts',
    ];

    public static function show(): void
    {
        $user = require_login();
        render('editor', [
            'title' => 'Create a photo',
            'overlays' => self::OVERLAYS,
            'images' => ImageRepository::findByUser($user->id),
        ]);
    }

    /**
     * Always answers with a redirect + flash: app.js reads the message and the
     * thumbnails from the page it lands on.
     */
    public static function create(): void
    {
        $user = require_login();
        csrf_check();

        $overlay = input_string($_POST, 'overlay');
        if (!isset(self::OVERLAYS[$overlay])) {
            self::fail('Choose an overlay.');
        }

        $path = self::uploadedPhoto();
        $photo = $path !== null ? ImageComposer::loadPhoto($path) : null;
        if ($photo === null) {
            self::fail('Invalid photo: PNG or JPEG, 5 MB and 12 megapixels maximum.');
        }

        $uuid = uuid_v4();
        $destination = image_path($uuid);
        $saved = false;
        try {
            if (ImageComposer::compose($photo, __DIR__ . '/../../public/overlays/' . $overlay . '.png', $destination)) {
                ImageRepository::create($uuid, $user->id);
                $saved = true;
            }
        } finally {
            // No orphan file if the composition or the INSERT failed
            if (!$saved && is_file($destination)) {
                unlink($destination);
            }
        }
        if (!$saved) {
            self::fail('The photo could not be saved. Try again later.');
        }

        flash('success', 'Photo published.');
        redirect('/editor');
    }

    /**
     * Temporary path of the uploaded photo, or null. With photo[]=... every
     * entry of $_FILES['photo'] is an array: the strict comparisons refuse it.
     */
    private static function uploadedPhoto(): ?string
    {
        $file = $_FILES['photo'] ?? null;
        if ($file === null || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return null;
        }
        return $file['tmp_name'];
    }

    private static function fail(string $message): never
    {
        flash('error', $message);
        redirect('/editor');
    }
}
