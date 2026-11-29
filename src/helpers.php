<?php

declare(strict_types=1);

function ps(string $str): string
{
    return htmlspecialchars($str);
}

function redirect(string $path): never
{
    header("Location: $path");
    exit();
}

function get_csrf_token(): string
{
    if (!isset($_SESSION['csrf'])) {
        $csrf = bin2hex(random_bytes(32));
        $_SESSION['csrf'] = $csrf;
        return $csrf;
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    $expected = $_SESSION['csrf'] ?? '';
    $received = $_POST['csrf'] ?? '';

    if ($expected === '' || !is_string($received) || !hash_equals($expected, $received)) {
        http_response_code(403);
        echo 'Requête invalide';
        exit();
    }
}

/**
 * $_POST/$_GET values can be arrays (name[]=x): only accept real strings.
 */
function input_string(array $source, string $key): string
{
    $value = $source[$key] ?? '';

    return is_string($value) ? $value : '';
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);

    ob_start();

    require __DIR__ . '/../views/' . $view . '.php';

    $content = ob_get_clean();

    require __DIR__ . '/../views/layout.php';
}

function uuid_v4(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

/**
 * The logged-in user, or null. Cached for the request; a session pointing
 * to a deleted account is cleared.
 */
function current_user(): ?User
{
    static $user = null;
    static $loaded = false;

    if (!$loaded) {
        $loaded = true;
        $id = $_SESSION['user_id'] ?? null;
        $user = is_int($id) ? UserRepository::findById($id) : null;
        if ($user === null) {
            unset($_SESSION['user_id']);
        }
    }
    return $user;
}

function require_login(): User
{
    $user = current_user();
    if ($user === null) {
        redirect('/login');
    }
    return $user;
}

/**
 * One-shot message shown on the next page (Post/Redirect/Get).
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * @return array{type: string, message: string}|null
 */
function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}
