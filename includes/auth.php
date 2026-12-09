<?php
/**
 * ReMarket - session & authentication helpers.
 * Include this file at the very top of every page.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function current_user_name(): string
{
    return (string) ($_SESSION['user_name'] ?? '');
}

/**
 * Protect a page: redirect guests to the login page and send them
 * back here after they sign in.
 */
function require_login(): void
{
    if (is_logged_in()) {
        return;
    }
    $path   = basename((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
    $query  = ($_SERVER['REQUEST_METHOD'] === 'GET') ? ($_SERVER['QUERY_STRING'] ?? '') : '';
    $target = $path . ($query !== '' ? '?' . $query : '');
    if (preg_match('/^[a-z\-]+\.php(\?[A-Za-z0-9=&%_.\-]*)?$/', $target)) {
        $_SESSION['redirect_after_login'] = $target;
    }
    flash('warning', 'Please log in to continue.');
    redirect('login.php');
}

/** Log a user in: regenerate the session id to prevent fixation. */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']    = (int) $user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start(); // fresh session so we can show a "logged out" message
    session_regenerate_id(true);
}
