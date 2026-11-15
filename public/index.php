<?php

declare(strict_types=1);

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/helpers.php';

$routes = [
    'GET /' => function () {
        echo 'Accueil';
    },
    'GET /login' => function () {
        echo 'Page login';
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
    echo 'Page Introuvable';
}
