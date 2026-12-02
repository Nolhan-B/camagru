<?php

declare(strict_types=1);

/**
 * Builds the final picture with GD. The photo is always decoded and redrawn:
 * nothing from the uploaded file itself (metadata, hidden code) is kept.
 */
final class ImageComposer
{
    // Same 4:3 format as the overlays in public/overlays
    private const WIDTH = 800;
    private const HEIGHT = 600;
    // A small file can decode to a huge bitmap (4 bytes per pixel, memory_limit 128M)
    private const MAX_PIXELS = 12_000_000;

    /**
     * Returns null if the file is not a readable PNG/JPEG of a reasonable size.
     */
    public static function loadPhoto(string $path): ?GdImage
    {
        // @: corrupted files emit warnings, and the null below already handles them
        $info = @getimagesize($path);
        if ($info === false || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            return null;
        }
        [$width, $height] = $info;
        if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS) {
            return null;
        }
        $photo = @imagecreatefromstring((string) file_get_contents($path));

        return $photo === false ? null : $photo;
    }

    /**
     * Crops the photo to 4:3 (centered), puts the overlay on top, writes a PNG.
     * $overlayPath must come from a whitelist, never from the request.
     */
    public static function compose(GdImage $photo, string $overlayPath, string $destination): bool
    {
        $width = imagesx($photo);
        $height = imagesy($photo);
        $scale = min($width / self::WIDTH, $height / self::HEIGHT);
        $cropWidth = max(1, (int) round(self::WIDTH * $scale));
        $cropHeight = max(1, (int) round(self::HEIGHT * $scale));

        $result = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        // White background for transparent PNGs
        imagefill($result, 0, 0, imagecolorallocate($result, 255, 255, 255));
        imagecopyresampled(
            $result,
            $photo,
            0,
            0,
            intdiv($width - $cropWidth, 2),
            intdiv($height - $cropHeight, 2),
            self::WIDTH,
            self::HEIGHT,
            $cropWidth,
            $cropHeight,
        );

        $overlay = imagecreatefrompng($overlayPath);
        if ($overlay === false) {
            return false;
        }
        // Alpha blending is on by default on a truecolor image: transparency is respected
        imagecopy($result, $overlay, 0, 0, 0, 0, self::WIDTH, self::HEIGHT);

        return imagepng($result, $destination);
    }
}
