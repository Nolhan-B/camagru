<?php

declare(strict_types=1);

// Fills the gallery with generated images (dev only, the editor does not exist yet).
// Usage: docker compose exec php php tests/seed_images.php [count] [username]
// Without username, uses (and creates if needed) the verified account seed_user / Password1.

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Models/User.php';
require __DIR__ . '/../src/Repositories/UserRepository.php';
require __DIR__ . '/../src/Repositories/ImageRepository.php';

const SEED_USERNAME = 'seed_user';
const SEED_PASSWORD = 'Password1';
const WIDTH = 800;
const HEIGHT = 600;

$count = (int) ($argv[1] ?? 8);
$username = $argv[2] ?? SEED_USERNAME;
if ($count < 1) {
    fwrite(STDERR, "count doit être >= 1\n");
    exit(1);
}

$user = UserRepository::findByUsername($username);
if ($user === null && $username !== SEED_USERNAME) {
    fwrite(STDERR, "Utilisateur $username introuvable\n");
    exit(1);
}
if ($user === null) {
    $id = UserRepository::create(SEED_USERNAME, 'seed_user@example.com', password_hash(SEED_PASSWORD, PASSWORD_DEFAULT), str_repeat('0', 64));
    UserRepository::confirmEmail($id);
    $user = UserRepository::findById($id);
}

for ($i = 1; $i <= $count; $i++) {
    $uuid = uuid_v4();
    $image = imagecreatetruecolor(WIDTH, HEIGHT);

    // Vertical gradient between two random colors
    [$r1, $g1, $b1] = [random_int(0, 255), random_int(0, 255), random_int(0, 255)];
    [$r2, $g2, $b2] = [random_int(0, 255), random_int(0, 255), random_int(0, 255)];
    for ($y = 0; $y < HEIGHT; $y++) {
        $t = $y / (HEIGHT - 1);
        $color = imagecolorallocate(
            $image,
            (int) ($r1 + ($r2 - $r1) * $t),
            (int) ($g1 + ($g2 - $g1) * $t),
            (int) ($b1 + ($b2 - $b1) * $t),
        );
        imageline($image, 0, $y, WIDTH - 1, $y, $color);
    }

    // A few translucent circles
    for ($c = 0; $c < 5; $c++) {
        $circle = imagecolorallocatealpha($image, random_int(0, 255), random_int(0, 255), random_int(0, 255), 70);
        $size = random_int(80, 300);
        imagefilledellipse($image, random_int(0, WIDTH), random_int(0, HEIGHT), $size, $size, $circle);
    }

    $white = imagecolorallocate($image, 255, 255, 255);
    imagestring($image, 5, 20, HEIGHT - 30, "seed #$i - {$user->username}", $white);

    if (!imagepng($image, image_path($uuid))) {
        fwrite(STDERR, "Impossible d'écrire " . image_path($uuid) . "\n");
        exit(1);
    }
    imagedestroy($image);
    ImageRepository::create($uuid, $user->id);
    echo "$uuid\n";
}

echo "$count image(s) ajoutée(s) pour {$user->username}\n";
