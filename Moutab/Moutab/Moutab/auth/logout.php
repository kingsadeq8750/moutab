<?php
/**
 * auth/logout.php — خروج
 */
require_once __DIR__ . '/../config/init.php';

if (function_exists('auth_logout')) {
    auth_logout();
} else {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

header('Location: /index.php');
exit;