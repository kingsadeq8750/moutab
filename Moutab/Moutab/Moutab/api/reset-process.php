<?php
/**
 * api/reset-process.php
 * ذخیره رمز عبور جدید
 */

require_once __DIR__ . '/../config/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('روش درخواست نامعتبر است', 405);
}

csrf_require();

// =====================================================
// بررسی session تأیید
// =====================================================
$phone = $_SESSION['reset_password_phone'] ?? '';
$verifiedAt = $_SESSION['reset_password_verified_at'] ?? 0;

if (!$phone || !$verifiedAt || (time() - $verifiedAt) > 600) {
    unset($_SESSION['reset_password_phone'], $_SESSION['reset_password_verified_at']);
    json_error('زمان مجاز به پایان رسیده. لطفاً دوباره تلاش کنید.', 401, [
        'redirect' => '/auth/forgot-password.php'
    ]);
}

// =====================================================
// دریافت ورودی‌ها
// =====================================================
$password        = $_POST['password'] ?? '';
$passwordConfirm = $_POST['password_confirm'] ?? '';

// =====================================================
// اعتبارسنجی
// =====================================================
$passCheck = validate_password_strength($password);
if (!$passCheck['valid']) {
    json_error($passCheck['error'], 422, ['field' => 'password']);
}

if ($password !== $passwordConfirm) {
    json_error('رمز عبور و تکرار آن یکسان نیستند', 422, ['field' => 'password_confirm']);
}

// =====================================================
// پیدا کردن کاربر
// =====================================================
$user = find_user_by_phone($phone);

if (!$user) {
    unset($_SESSION['reset_password_phone'], $_SESSION['reset_password_verified_at']);
    json_error('کاربر یافت نشد', 404, [
        'redirect' => '/auth/forgot-password.php'
    ]);
}

// =====================================================
// به‌روزرسانی رمز
// =====================================================
try {
    update_user_password((int)$user['id'], $password);
} catch (Exception $e) {
    json_error('خطا در ذخیره رمز عبور', 500);
}

// =====================================================
// پاک کردن session
// =====================================================
unset(
    $_SESSION['reset_password_phone'],
    $_SESSION['reset_password_verified_at'],
    $_SESSION['forgot_password_phone'],
    $_SESSION['forgot_password_started_at']
);

// =====================================================
// پاسخ
// =====================================================
json_response([
    'status'   => 'success',
    'message'  => 'رمز عبور با موفقیت تغییر کرد',
    'redirect' => '/auth/login.php',
]);