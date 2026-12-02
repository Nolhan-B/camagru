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
    $content = render_partial($view, $data);
    $title = $data['title'] ?? null;

    require __DIR__ . '/../views/layout.php';
}

/**
 * Renders a view without the layout and returns the HTML.
 */
function render_partial(string $view, array $data = []): string
{
    extract($data, EXTR_SKIP);

    ob_start();
    require __DIR__ . '/../views/' . $view . '.php';

    return (string) ob_get_clean();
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
        flash('error', 'Connecte-toi pour accéder à cette page.');
        if (wants_json()) {
            // fetch() would follow a redirect silently: let app.js change the page
            json_response(['redirect' => '/login']);
        }
        redirect('/login');
    }
    return $user;
}

/**
 * True for the requests sent by app.js; plain forms keep working with redirects.
 */
function wants_json(): bool
{
    return ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
}

function json_response(array $data): never
{
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit();
}

/**
 * APP_URL comes from .env: never build links from the Host header, an
 * attacker could forge it and get a link to his own domain.
 */
function absolute_url(string $path): string
{
    return rtrim((string) getenv('APP_URL'), '/') . $path;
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

/**
 * A page number from the request: digits only (no sign, dot or spaces), >= 1.
 * Returns null otherwise.
 */
function parse_page(string $value): ?int
{
    if (!ctype_digit($value) || strlen($value) > 9) {
        return null;
    }
    $page = (int) $value;

    return $page >= 1 ? $page : null;
}

function is_uuid(string $value): bool
{
    return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $value) === 1;
}

/**
 * Images are stored as data/uploads/<uuid>.png and served by nginx under /uploads/.
 */
function image_path(string $uuid): string
{
    return __DIR__ . '/../data/uploads/' . $uuid . '.png';
}

function image_url(string $uuid): string
{
    return '/uploads/' . $uuid . '.png';
}

function format_date(string $datetime): string
{
    return date('d/m/Y à H:i', strtotime($datetime));
}

function not_found(): never
{
    http_response_code(404);
    render('404', ['title' => 'Page introuvable']);
    exit();
}
