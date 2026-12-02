<?php

declare(strict_types=1);

session_start();

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Models/User.php';
require __DIR__ . '/../src/Models/Image.php';
require __DIR__ . '/../src/Models/Comment.php';
require __DIR__ . '/../src/Repositories/UserRepository.php';
require __DIR__ . '/../src/Repositories/ImageRepository.php';
require __DIR__ . '/../src/Repositories/LikeRepository.php';
require __DIR__ . '/../src/Repositories/CommentRepository.php';
require __DIR__ . '/../src/Repositories/LoginAttemptRepository.php';
require __DIR__ . '/../src/Validators/UserValidator.php';
require __DIR__ . '/../src/Validators/CommentValidator.php';
require __DIR__ . '/../src/Mailer.php';
require __DIR__ . '/../src/ImageComposer.php';
require __DIR__ . '/../src/Controllers/AuthController.php';
require __DIR__ . '/../src/Controllers/PasswordResetController.php';
require __DIR__ . '/../src/Controllers/ProfileController.php';
require __DIR__ . '/../src/Controllers/GalleryController.php';
require __DIR__ . '/../src/Controllers/ImageController.php';
require __DIR__ . '/../src/Controllers/UserController.php';
require __DIR__ . '/../src/Controllers/EditorController.php';

$routes = [
    'GET /' => [GalleryController::class, 'index'],
    'GET /image' => [ImageController::class, 'show'],
    'POST /image/like' => [ImageController::class, 'toggleLike'],
    'POST /image/comment' => [ImageController::class, 'comment'],
    'POST /image/delete' => [ImageController::class, 'delete'],
    'GET /editor' => [EditorController::class, 'show'],
    'POST /editor' => [EditorController::class, 'create'],
    'GET /users' => [UserController::class, 'show'],
    'GET /register' => [AuthController::class, 'showRegister'],
    'POST /register' => [AuthController::class, 'register'],
    'GET /verify' => [AuthController::class, 'verify'],
    'GET /resend-verification' => [AuthController::class, 'showResendVerification'],
    'POST /resend-verification' => [AuthController::class, 'resendVerification'],
    'GET /login' => [AuthController::class, 'showLogin'],
    'POST /login' => [AuthController::class, 'login'],
    'POST /logout' => [AuthController::class, 'logout'],
    'GET /forgot-password' => [PasswordResetController::class, 'showForgot'],
    'POST /forgot-password' => [PasswordResetController::class, 'forgot'],
    'GET /reset-password' => [PasswordResetController::class, 'showReset'],
    'POST /reset-password' => [PasswordResetController::class, 'reset'],
    'GET /profile' => [ProfileController::class, 'show'],
    'POST /profile/username' => [ProfileController::class, 'updateUsername'],
    'POST /profile/email' => [ProfileController::class, 'updateEmail'],
    'POST /profile/password' => [ProfileController::class, 'updatePassword'],
    'POST /profile/notifications' => [ProfileController::class, 'updateNotifications'],
];

$method = $_SERVER['REQUEST_METHOD'];

$url = $_SERVER['REQUEST_URI'];
$path = parse_url($url, PHP_URL_PATH);

$key = "$method $path";

if (array_key_exists($key, $routes)) {
    $routes[$key]();
} else {
    not_found();
}
