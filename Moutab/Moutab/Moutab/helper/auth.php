<?php
/**
 * helpers/auth.php
 * توابع مدیریت کاربر
 */

// =====================================================
// SESSION MANAGEMENT
// =====================================================

function auth_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    
    global $pdo;
    static $user = null;
    static $loaded = false;
    
    if ($loaded) return $user;
    $loaded = true;
    
    try {
        $stmt = $pdo->prepare("
            SELECT id, name, email, phone, role, is_verified, created_at 
            FROM users 
            WHERE id = :id AND is_active = 1 
            LIMIT 1
        ");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    } catch (Exception $e) {
        $user = null;
    }
    
    return $user;
}

function auth_check(): bool {
    return auth_user() !== null;
}

function auth_id(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function auth_login(int $userId): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['logged_in_at'] = time();
    
    global $pdo;
    try {
        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id")
            ->execute([':id' => $userId]);
    } catch (Exception $e) {}
}

function auth_logout(): void {
    $_SESSION = [];
    
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

function auth_require(): void {
    if (!auth_check()) {
        header('Location: /auth/login.php');
        exit;
    }
}

function auth_redirect_if_logged(): void {
    if (auth_check()) {
        $redirect = $_SESSION['redirect_after_login'] ?? '/auth/account.php';
        unset($_SESSION['redirect_after_login']);
        header('Location: ' . $redirect);
        exit;
    }
}

function auth_is_admin(): bool {
    $user = auth_user();
    return $user && $user['role'] === 'admin';
}

// =====================================================
// PHONE UTILITIES
// =====================================================

function validate_iranian_phone(string $phone): bool {
    return preg_match('/^09\d{9}$/', $phone) === 1;
}

function normalize_phone(string $phone): string {
    // تبدیل اعداد فارسی/عربی به انگلیسی
    $phone = str_replace(
        ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩'],
        ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'],
        $phone
    );
    
    // حذف هر چیزی جز عدد
    $phone = preg_replace('/\D/', '', $phone);
    
    // حذف پیشوندهای بین‌المللی
    if (strlen($phone) === 14 && str_starts_with($phone, '0098')) {
        $phone = '0' . substr($phone, 4);
    } elseif (strlen($phone) === 12 && str_starts_with($phone, '98')) {
        $phone = '0' . substr($phone, 2);
    } elseif (strlen($phone) === 10 && str_starts_with($phone, '9')) {
        $phone = '0' . $phone;
    }
    
    return $phone;
}

// =====================================================
// EMAIL UTILITIES
// =====================================================

function validate_email(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// =====================================================
// PASSWORD UTILITIES
// =====================================================

function validate_password_strength(string $password): array {
    if (strlen($password) < 8) {
        return ['valid' => false, 'error' => 'رمز عبور باید حداقل ۸ کاراکتر باشد'];
    }
    
    $hasLetter = preg_match('/[a-zA-Z]/', $password);
    $hasNumber = preg_match('/\d/', $password);
    
    if (!$hasLetter || !$hasNumber) {
        return ['valid' => false, 'error' => 'رمز عبور باید شامل حروف و اعداد باشد'];
    }
    
    return ['valid' => true, 'error' => ''];
}

function hash_password(string $password): string {
    return password_hash($password, PASSWORD_ARGON2ID);
}

function verify_password(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

// =====================================================
// FIND USER
// =====================================================

function find_user_by_phone(string $phone): ?array {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = :phone LIMIT 1");
        $stmt->execute([':phone' => $phone]);
        return $stmt->fetch() ?: null;
    } catch (Exception $e) {
        return null;
    }
}

function find_user_by_email(string $email): ?array {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch() ?: null;
    } catch (Exception $e) {
        return null;
    }
}

function find_user_by_login(string $login): ?array {
    // اگر ایمیل بود
    if (str_contains($login, '@')) {
        return find_user_by_email($login);
    }
    // وگرنه شماره موبایل
    return find_user_by_phone(normalize_phone($login));
}

// =====================================================
// CREATE USER
// =====================================================

function create_user(string $phone, string $password, ?string $name = null, ?string $email = null): int {
    global $pdo;
    
    $hash = hash_password($password);
    
    $stmt = $pdo->prepare("
        INSERT INTO users (phone, password_hash, name, email, is_verified, is_active)
        VALUES (:phone, :hash, :name, :email, 1, 1)
    ");
    $stmt->execute([
        ':phone' => $phone,
        ':hash' => $hash,
        ':name' => $name,
        ':email' => $email,
    ]);
    
    return (int)$pdo->lastInsertId();
}

function update_user_password(int $userId, string $newPassword): void {
    global $pdo;
    $hash = hash_password($newPassword);
    $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id")
        ->execute([':hash' => $hash, ':id' => $userId]);
}