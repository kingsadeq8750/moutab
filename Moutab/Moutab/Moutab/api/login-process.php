<?php
/**
 * api/login-process.php
 * پردازش ورود کاربر
 */

require_once __DIR__ . '/../config/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('روش درخواست نامعتبر است', 405);
}

csrf_require();

// =====================================================
// دریافت ورودی‌ها
// =====================================================
$login    = trim($_POST['login'] ?? '');
$password = $_POST['password'] ?? '';
$captcha  = trim($_POST['captcha'] ?? '');
$remember = !empty($_POST['remember']);

// =====================================================
// اعتبارسنجی
// =====================================================
if (empty($login)) {
    json_error('موبایل یا ایمیل را وارد کنید', 422, ['field' => 'login']);
}

if (empty($password)) {
    json_error('رمز عبور را وارد کنید', 422, ['field' => 'password']);
}

if (!captcha_verify($captcha)) {
    json_error('کد امنیتی نادرست است', 422, ['field' => 'captcha']);
}

// =====================================================
// Rate Limiting
// =====================================================
$ip = get_client_ip();

if (!rate_limit_check('login_ip_' . $ip, 'login', 10, 900)) { // ۱۰ تلاش در ۱۵ دقیقه
    $remaining = rate_limit_remaining('login_ip_' . $ip, 'login');
    json_error(
        'تعداد تلاش‌های شما زیاد است. لطفاً ' . ceil($remaining / 60) . ' دقیقه دیگر تلاش کنید.',
        429
    );
}

// =====================================================
// پیدا کردن کاربر
// =====================================================
$user = find_user_by_login($login);

if (!$user) {
    rate_limit_increment('login_ip_' . $ip, 'login');
    log_login_attempt($login, false);
    // پیام یکسان برای امنیت (کاربر وجود دارد یا نه، مشخص نشود)
    json_error('موبایل/ایمیل یا رمز عبور اشتباه است', 401, ['field' => 'login']);
}

// بررسی فعال بودن
if (empty($user['is_active'])) {
    json_error('حساب کاربری شما غیرفعال است. با پشتیبانی تماس بگیرید.', 403);
}

// بررسی رمز
if (!verify_password($password, $user['password_hash'])) {
    rate_limit_increment('login_ip_' . $ip, 'login');
    log_login_attempt($login, false);
    json_error('موبایل/ایمیل یا رمز عبور اشتباه است', 401, ['field' => 'password']);
}

// =====================================================
// ورود موفق
// =====================================================
rate_limit_reset('login_ip_' . $ip, 'login');
log_login_attempt($login, true);

// تنظیم Remember Me (۳۰ روز)
if ($remember) {
    $token = bin2hex(random_bytes(32));
    // بعداً جدول remember_tokens اضافه می‌کنیم
    // فعلاً فقط session طولانی می‌کنیم
    $_SESSION['remember'] = true;
}

// ورود
auth_login((int)$user['id']);

// اگر رمز hash قدیمی است، به‌روزرسانی کن
if (password_needs_rehash($user['password_hash'], PASSWORD_ARGON2ID)) {
    update_user_password((int)$user['id'], $password);
}

// =====================================================
// پاسخ
// =====================================================
$redirect = $_SESSION['redirect_after_login'] ?? '/auth/account.php';
unset($_SESSION['redirect_after_login']);

json_response([
    'status' => 'success',
    'message' => 'ورود موفق',
    'redirect' => $redirect,
    'user' => [
        'id' => (int)$user['id'],
        'name' => $user['name'],
        'phone' => $user['phone'],
    ],
]);