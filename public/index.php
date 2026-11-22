<?php

declare(strict_types=1);

session_start();

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Models/User.php';
require __DIR__ . '/../src/Repositories/UserRepository.php';

$routes = [
    'GET /' => function () {
        render('home', ['title' => 'Acceuil']);
    },
    'GET /login' => function () {
        echo 'Page login';
    },
    'GET /register' => function () {
        render('register');
    },
];

$method = $_SERVER['REQUEST_METHOD'];

$url = $_SERVER['REQUEST_URI'];
$path = parse_url($url, PHP_URL_PATH);

$key = "$method $path";

if (array_key_exists($key, $routes)) {
    $routes[$key]();
} else {
    http_response_code(404);
    render('404');
}
