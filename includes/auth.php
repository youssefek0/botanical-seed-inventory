<?php
/**
 * Sessions, manager authorization, CSRF protection, flash messages and escaping.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** HTML-escape user-supplied text before output. */
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_manager(): bool
{
    return (current_user()['role'] ?? '') === 'manager';
}

/**
 * Server-side access rule for J3 (and create/delete): only a logged-in
 * inventory manager may continue. Called on BOTH the GET and the POST of
 * every mutation page, so hiding a button is never the only protection.
 */
function require_manager(): void
{
    if (!is_manager()) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            http_response_code(403);
            exit('403 Forbidden: an inventory manager session is required.');
        }
        set_flash('warning', 'Please sign in as an inventory manager to continue.');
        $query = $_SERVER['QUERY_STRING'] ?? '';
        $next  = urlencode(basename($_SERVER['SCRIPT_NAME'] ?? 'index.php') . ($query !== '' ? "?$query" : ''));
        header("Location: login.php?next=$next");
        exit;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

/** Rejects a POST whose CSRF token is missing or wrong, before any DB write. */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('400 Bad Request: invalid or missing CSRF token.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/** Only allow redirects back into this app (prevents open redirects). */
function safe_next(string $next): string
{
    return preg_match('/^[a-z_]+\.php(\?[\w=&%.\-]*)?$/i', ltrim($next, '/')) ? ltrim($next, '/') : 'index.php';
}
