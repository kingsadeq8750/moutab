<?php
/**
 * api/signup-process.php
 * پردازش ثبت‌نام کاربر جدید
 */

require_once __DIR__ . '/../config/init.php';

// فقط POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('روش درخواست نامعتبر است', 405);
}

// بررسی CSRF
csrf_require();

// =====================================================
// دریافت و پاک‌سازی ورودی‌ها
// =====================================================
$name            = trim($_POST['name'] ?? '');
$phone           = normalize_phone($_POST['phone'] ?? '');
$email           = trim($_POST['email'] ?? '');
$password        = $_POST['password'] ?? '';
$passwordConfirm = $_POST['password_confirm'] ?? '';
$captcha         = trim($_POST['captcha'] ?? '');
$terms           = isset($_POST['terms']);

// =====================================================
// اعتبارسنجی
// =====================================================

// نام (اختیاری - اگر بود، معتبر)
if ($name !== '' && mb_strlen($name) < 2) {
    json_error('نام باید حداقل ۲ کاراکتر باشد', 422, ['field' => 'name']);
}

// موبایل
if (empty($phone)) {
    json_error('شماره موبایل الزامی است', 422, ['field' => 'phone']);
}
if (!validate_iranian_phone($phone)) {
    json_error('شماره موبایل معتبر نیست (مثال: 09123456789)', 422, ['field' => 'phone']);
}

// ایمیل (اختیاری)
if ($email !== '' && !validate_email($email)) {
    json_error('ایمیل معتبر نیست', 422, ['field' => 'email']);
}

// رمز عبور
$passCheck = validate_password_strength($password);
if (!$passCheck['valid']) {
    json_error($passCheck['error'], 422, ['field' => 'password']);
}

if ($password !== $passwordConfirm) {
    json_error('رمز عبور و تکرار آن یکسان نیستند', 422, ['field' => 'password_confirm']);
}

// قوانین
if (!$terms) {
    json_error('پذیرش قوانین الزامی است', 422, ['field' => 'terms']);
}

// کپچا
if (!captcha_verify($captcha)) {
    json_error('کد امنیتی نادرست است', 422, ['field' => 'captcha']);
}

// =====================================================
// Rate Limiting (جلوگیری از ثبت‌نام مکرر)
// =====================================================
$ip = get_client_ip();
if (!rate_limit_check('ip_' . $ip, 'signup', 5, 3600)) { // حداکثر ۵ ثبت‌نام در ۱ ساعت
    $remaining = rate_limit_remaining('ip_' . $ip, 'signup');
    json_error(
        'تعداد تلاش‌های شما از حد مجاز گذشته. لطفاً ' . ceil($remaining / 60) . ' دقیقه دیگر تلاش کنید.',
        429
    );
}

if (!rate_limit_check('phone_' . $phone, 'signup', 3, 3600)) { // حداکثر ۳ بار برای هر شماره
    json_error('برای این شماره قبلاً درخواست ثبت‌نام انجام شده. لطفاً بعداً تلاش کنید.', 429);
}

// =====================================================
// بررسی تکراری نبودن
// =====================================================
try {
    // شماره تکراری
    if (find_user_by_phone($phone)) {
        rate_limit_increment('ip_' . $ip, 'signup');
        json_error('این شماره موبایل قبلاً ثبت‌نام کرده است. وارد شوید.', 422, ['field' => 'phone']);
    }
    
    // ایمیل تکراری
    if ($email !== '' && find_user_by_email($email)) {
        rate_limit_increment('ip_' . $ip, 'signup');
        json_error('این ایمیل قبلاً استفاده شده است', 422, ['field' => 'email']);
    }
    
} catch (Exception $e) {
    json_error('خطای سرور، لطفاً دوباره تلاش کنید', 500);
}

// =====================================================
// ذخیره اطلاعات موقت در session
// =====================================================
$_SESSION['pending_signup'] = [
    'name'     => $name,
    'phone'    => $phone,
    'email'    => $email,
    'password' => $password, // موقت در session، پس از تأیید hash می‌شود
    'time'     => time(),
];

// =====================================================
// ارسال کد OTP
// =====================================================

// حذف کدهای قبلی برای این شماره
try {
    $pdo->prepare("DELETE FROM otp_codes WHERE phone = :phone AND purpose = 'signup' AND verified = 0")
        ->execute([':phone' => $phone]);
} catch (Exception $e) {}

// تولید کد ۶ رقمی
$otp = random_int(100000, 999999);
$hash = password_hash((string)$otp, PASSWORD_DEFAULT);
$expiresAt = date('Y-m-d H:i:s', time() + 120); // ۲ دقیقه

try {
    $stmt = $pdo->prepare("
        INSERT INTO otp_codes (phone, code_hash, purpose, expires_at)
        VALUES (:phone, :hash, 'signup', :exp)
    ");
    $stmt->execute([
        ':phone' => $phone,
        ':hash' => $hash,
        ':exp' => $expiresAt,
    ]);
} catch (Exception $e) {
    json_error('خطا در ذخیره کد تأیید', 500);
}

// ارسال پیامک
$smsResult = send_otp_sms($phone, (string)$otp, 'signup');

// لاگ کردن در Rate Limiter
rate_limit_increment('ip_' . $ip, 'signup');
rate_limit_increment('phone_' . $phone, 'signup');

// پاسخ
$response = [
    'status' => 'success',
    'message' => 'کد تأیید به شماره شما ارسال شد',
    'phone' => $phone,
    'redirect' => '/auth/verify.php?phone=' . urlencode($phone),
];

// در حالت تست، کد را هم بفرست (فقط در حالت تست)
$smsConfig = sms_config();
if (!empty($smsConfig['test_mode'])) {
    $response['test_otp'] = (string)$otp;
    $response['test_mode'] = true;
}

json_response($response);