<?php
// Shared admin session helpers. Include at the top of every admin page.
require_once __DIR__ . '/../config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('tn_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

const TN_ADMIN_IDLE_LIMIT = 7200; // log out after 2 hours of inactivity

function tn_admin_logged_in() {
    if (empty($_SESSION['tn_admin'])) return false;
    if (time() - ($_SESSION['tn_admin_seen'] ?? 0) > TN_ADMIN_IDLE_LIMIT) {
        tn_admin_logout();
        return false;
    }
    $_SESSION['tn_admin_seen'] = time();
    return true;
}

function tn_admin_require_login() {
    if (!tn_admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
    header('Cache-Control: no-store, no-cache, must-revalidate');
}

function tn_admin_logout() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function tn_admin_csrf() {
    if (empty($_SESSION['tn_csrf'])) $_SESSION['tn_csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['tn_csrf'];
}
