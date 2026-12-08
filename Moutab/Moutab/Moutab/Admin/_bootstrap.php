<?php
/**
 * admin/_bootstrap.php
 * راه‌اندازی امن پنل ادمین
 */
require_once __DIR__ . '/../config/init.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

/* ────── بررسی لاگین ────── */
function admin_check(): bool {
    return !empty($_SESSION['admin_id']);
}

function admin_user(): ?array {
    global $pdo;
    if (!admin_check()) return null;
    static $cache = null;
    if ($cache !== null) return $cache;
    try {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = :id AND is_active = 1 LIMIT 1");
        $stmt->execute([':id' => (int)$_SESSION['admin_id']]);
        $cache = $stmt->fetch() ?: null;
    } catch (Exception $e) { $cache = null; }
    return $cache;
}

function admin_require(): void {
    if (!admin_check()) {
        header('Location: /admin/login.php');
        exit;
    }
}

function admin_login(int $adminId): void {
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['admin_logged_at'] = time();
}

function admin_logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ────── CSRF برای ادمین ────── */
function admin_csrf(): string {
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['admin_csrf'];
}

function admin_csrf_field(): string {
    return '<input type="hidden" name="admin_csrf" value="' . admin_csrf() . '">';
}

function admin_csrf_verify(): bool {
    $t = $_POST['admin_csrf'] ?? '';
    if ($t === '' || empty($_SESSION['admin_csrf'])) return false;
    return hash_equals($_SESSION['admin_csrf'], $t);
}

function admin_flash(string $msg, string $type = 'success'): void {
    $_SESSION['admin_flash'] = ['msg' => $msg, 'type' => $type];
}

function admin_take_flash(): ?array {
    $f = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return $f;
}