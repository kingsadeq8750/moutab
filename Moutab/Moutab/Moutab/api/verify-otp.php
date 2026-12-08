<?php
/**
 * api/verify-otp.php
 * تأیید کد OTP و تکمیل ثبت‌نام
 */

require_once __DIR__ . '/../config/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('روش درخواست نامعتبر است', 405);
}

csrf_require();

// =====================================================
// دریافت ورودی‌ها
// =====================================================
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$phone   = normalize_phone($input['phone'] ?? '');
$code    = trim($input['code'] ?? '');
$purpose = $input['purpose'] ?? 'signup';

// اعتبارسنجی
if (!validate_iranian_phone($phone)) {
    json_error('شماره موبایل نامعتبر است', 422);
}

if (!preg_match('/^\d{6}$/', $code)) {
    json_error('کد تأیید باید ۶ رقم باشد', 422);
}

if (!in_array($purpose, ['signup', 'login', 'forgot'])) {
    json_error('نوع درخواست نامعتبر است', 422);
}

// =====================================================
// Rate Limiting - حداکثر ۵ تلاش در ۱۵ دقیقه
// =====================================================
$key = 'verify_' . $phone . '_' . $purpose;

if (!rate_limit_check($key, 'verify', 5, 900)) {
    $remaining = rate_limit_remaining($key, 'verify');
    json_error(
        'تعداد تلاش‌های شما زیاد است. لطفاً ' . ceil($remaining / 60) . ' دقیقه دیگر تلاش کنید.',
        429
    );
}

// =====================================================
// پیدا کردن کد فعال
// =====================================================
try {
    $stmt = $pdo->prepare("
        SELECT * FROM otp_codes
        WHERE phone = :phone 
          AND purpose = :purpose 
          AND verified = 0 
          AND expires_at > NOW()
        ORDER BY id DESC 
        LIMIT 1
    ");
    $stmt->execute([':phone' => $phone, ':purpose' => $purpose]);
    $otpRow = $stmt->fetch();
} catch (Exception $e) {
    json_error('خطای سرور', 500);
}

if (!$otpRow) {
    rate_limit_increment($key, 'verify');
    json_error('کد تأیید یافت نشد یا منقضی شده. لطفاً کد جدید دریافت کنید.', 422);
}

// بررسی تعداد تلاش‌ها برای این کد
if ((int)$otpRow['attempts'] >= 5) {
    json_error('تعداد تلاش‌های ناموفق زیاد است. لطفاً کد جدید دریافت کنید.', 429);
}

// =====================================================
// تأیید کد
// =====================================================
$isValid = password_verify($code, $otpRow['code_hash']);

if (!$isValid) {
    // افزایش تعداد تلاش‌ها
    try {
        $pdo->prepare("UPDATE otp_codes SET attempts = attempts + 1 WHERE id = :id")
            ->execute([':id' => $otpRow['id']]);
    } catch (Exception $e) {}
    
    rate_limit_increment($key, 'verify');
    
    $remainingAttempts = 5 - ((int)$otpRow['attempts'] + 1);
    json_error(
        'کد وارد شده نادرست است. ' . max(0, $remainingAttempts) . ' تلاش باقی‌مانده.',
        422
    );
}

// =====================================================
// علامت‌گذاری کد به عنوان تأیید شده
// =====================================================
try {
    $pdo->prepare("UPDATE otp_codes SET verified = 1 WHERE id = :id")
        ->execute([':id' => $otpRow['id']]);
} catch (Exception $e) {}

// موفقیت - پاک کردن Rate Limit
rate_limit_reset($key, 'verify');

// =====================================================
// برای signup: ایجاد کاربر
// =====================================================
if ($purpose === 'signup') {
    $pending = $_SESSION['pending_signup'] ?? null;
    
    if (!$pending || $pending['phone'] !== $phone) {
        json_error('اطلاعات ثبت‌نام یافت نشد. لطفاً دوباره ثبت‌نام کنید.', 400, [
            'redirect' => '/auth/signup.php'
        ]);
    }
    
    // بررسی انقضای pending (۱۰ دقیقه)
    if (time() - $pending['time'] > 600) {
        unset($_SESSION['pending_signup']);
        json_error('زمان ثبت‌نام منقضی شده. لطفاً دوباره تلاش کنید.', 400, [
            'redirect' => '/auth/signup.php'
        ]);
    }
    
    // بررسی تکراری نبودن مجدد (شاید در این فاصله یکی ثبت کرده)
    if (find_user_by_phone($phone)) {
        unset($_SESSION['pending_signup']);
        json_error('این شماره قبلاً ثبت‌نام کرده است', 422, [
            'redirect' => '/auth/login.php'
        ]);
    }
    
    try {
        $userId = create_user(
            $phone,
            $pending['password'],
            $pending['name'] ?: null,
            $pending['email'] ?: null
        );
        
        // ورود خودکار
        auth_login($userId);
        
        // پاک کردن pending
        unset($_SESSION['pending_signup']);
        
        // لاگ
        log_login_attempt($phone, true);
        
        json_response([
            'status' => 'success',
            'message' => 'ثبت‌نام با موفقیت انجام شد',
            'redirect' => '/auth/account.php',
        ]);
        
    } catch (Exception $e) {
        json_error('خطا در ایجاد حساب کاربری', 500);
    }
}

// =====================================================
// برای forgot: اجازه تغییر رمز
// =====================================================
if ($purpose === 'forgot') {
    $_SESSION['reset_password_phone'] = $phone;
    $_SESSION['reset_password_verified_at'] = time();
    
    json_response([
        'status' => 'success',
        'message' => 'شماره تأیید شد',
        'redirect' => '/auth/reset-password.php',
    ]);
}

// =====================================================
// برای login (اگر پیاده‌سازی شود)
// =====================================================
json_error('نوع درخواست پشتیبانی نمی‌شود', 400);