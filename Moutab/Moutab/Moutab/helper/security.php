<?php
/**
 * helpers/security.php
 * توابع امنیتی: CSRF، Rate Limiting، Sanitization
 */

// =====================================================
// CSRF TOKEN
// =====================================================

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(): bool {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_require(): void {
    if (!verify_csrf()) {
        http_response_code(419);
        die(json_encode([
            'status' => 'error',
            'message' => 'نشست منقضی شده. لطفاً صفحه را رفرش کنید.',
        ]));
    }
}

// =====================================================
// RATE LIMITING
// =====================================================

/**
 * بررسی محدودیت
 * @return bool true اگر اجازه دارد، false اگر نه
 */
function rate_limit_check(string $identifier, string $action, int $max, int $window = 900): bool {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT attempts, expires_at FROM rate_limits 
            WHERE identifier = :id AND action = :action
            LIMIT 1
        ");
        $stmt->execute([':id' => $identifier, ':action' => $action]);
        $row = $stmt->fetch();
        
        if (!$row) return true; // هنوز ثبت نشده → آزاد
        
        // اگر منقضی شده، پاک کن
        if (strtotime($row['expires_at']) < time()) {
            $pdo->prepare("DELETE FROM rate_limits WHERE identifier = :id AND action = :action")
                ->execute([':id' => $identifier, ':action' => $action]);
            return true;
        }
        
        return (int)$row['attempts'] < $max;
    } catch (Exception $e) {
        // در صورت خطا، اجازه بده (fail open)
        return true;
    }
}

function rate_limit_increment(string $identifier, string $action, int $window = 900): void {
    global $pdo;
    
    try {
        $expires = date('Y-m-d H:i:s', time() + $window);
        
        $stmt = $pdo->prepare("
            INSERT INTO rate_limits (identifier, action, attempts, expires_at)
            VALUES (:id, :action, 1, :exp)
            ON DUPLICATE KEY UPDATE 
                attempts = attempts + 1
        ");
        $stmt->execute([
            ':id' => $identifier,
            ':action' => $action,
            ':exp' => $expires,
        ]);
    } catch (Exception $e) {
        // نادیده بگیر
    }
}

function rate_limit_reset(string $identifier, string $action): void {
    global $pdo;
    try {
        $pdo->prepare("DELETE FROM rate_limits WHERE identifier = :id AND action = :action")
            ->execute([':id' => $identifier, ':action' => $action]);
    } catch (Exception $e) {
        // نادیده بگیر
    }
}

/**
 * زمان باقی‌مانده تا آزاد شدن
 */
function rate_limit_remaining(string $identifier, string $action): int {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT expires_at FROM rate_limits 
            WHERE identifier = :id AND action = :action
            LIMIT 1
        ");
        $stmt->execute([':id' => $identifier, ':action' => $action]);
        $row = $stmt->fetch();
        
        if (!$row) return 0;
        
        $remaining = strtotime($row['expires_at']) - time();
        return max(0, $remaining);
    } catch (Exception $e) {
        return 0;
    }
}

// =====================================================
// IP و CLIENT
// =====================================================

function get_client_ip(): string {
    $keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = explode(',', $_SERVER[$key])[0];
            return trim($ip);
        }
    }
    return '0.0.0.0';
}

// =====================================================
// JSON RESPONSE
// =====================================================

function json_response(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_success(string $message = '', array $extra = []): void {
    json_response(array_merge([
        'status' => 'success',
        'message' => $message,
    ], $extra));
}

function json_error(string $message, int $code = 400, array $extra = []): void {
    json_response(array_merge([
        'status' => 'error',
        'message' => $message,
    ], $extra), $code);
}

// =====================================================
// LOGIN ATTEMPTS LOG
// =====================================================

function log_login_attempt(string $identifier, bool $success): void {
    global $pdo;
    try {
        $pdo->prepare("
            INSERT INTO login_attempts (identifier, ip, success)
            VALUES (:id, :ip, :success)
        ")->execute([
            ':id' => $identifier,
            ':ip' => get_client_ip(),
            ':success' => $success ? 1 : 0,
        ]);
    } catch (Exception $e) {
        // نادیده بگیر
    }
}