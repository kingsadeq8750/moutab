<?php
/**
 * api/forgot-process.php
 * بررسی شماره و ارسال کد بازیابی
 */

require_once __DIR__ . '/../config/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('روش درخواست نامعتبر است', 405);
}

csrf_require();

// =====================================================
// دریافت ورودی‌ها
// =====================================================
$phone   = normalize_phone($_POST['phone'] ?? '');
$captcha = trim($_POST['captcha'] ?? '');

// اعتبارسنجی
if (!validate_iranian_phone($phone)) {
    json_error('شماره موبایل معتبر نیست', 422, ['field' => 'phone']);
}

if (!captcha_verify($captcha)) {
    json_error('کد امنیتی نادرست است', 422, ['field' => 'captcha']);
}

// =====================================================
// Rate Limiting
// =====================================================
$ip = get_client_ip();

if (!rate_limit_check('forgot_ip_' . $ip, 'forgot', 5, 900)) { // ۵ بار در ۱۵ دقیقه
    $remaining = rate_limit_remaining('forgot_ip_' . $ip, 'forgot');
    json_error(
        'تعداد تلاش‌های شما زیاد است. لطفاً ' . ceil($remaining / 60) . ' دقیقه دیگر تلاش کنید.',
        429
    );
}

if (!rate_limit_check('forgot_phone_' . $phone, 'send', 3, 900)) { // ۳ بار برای هر شماره
    $remaining = rate_limit_remaining('forgot_phone_' . $phone, 'send');
    json_error(
        'برای این شماره به‌تازگی درخواست ارسال شده. لطفاً ' . ceil($remaining / 60) . ' دقیقه دیگر تلاش کنید.',
        429
    );
}

// =====================================================
// بررسی وجود کاربر
// =====================================================
$user = find_user_by_phone($phone);

if (!$user) {
    rate_limit_increment('forgot_ip_' . $ip, 'forgot');
    // پیام کلی برای امنیت (نگوییم شماره وجود دارد یا نه)
    json_error('اگر این شماره در سیستم ثبت شده باشد، کد بازیابی برای شما ارسال می‌شود.', 404);
}

if (empty($user['is_active'])) {
    json_error('حساب کاربری شما غیرفعال است. با پشتیبانی تماس بگیرید.', 403);
}

// =====================================================
// پاک کردن کدهای قبلی
// =====================================================
try {
    $pdo->prepare("DELETE FROM otp_codes WHERE phone = :phone AND purpose = 'forgot' AND verified = 0")
        ->execute([':phone' => $phone]);
} catch (Exception $e) {}

// =====================================================
// تولید و ذخیره OTP
// =====================================================
$otp = random_int(100000, 999999);
$hash = password_hash((string)$otp, PASSWORD_DEFAULT);
$expiresAt = date('Y-m-d H:i:s', time() + 120);

try {
    $pdo->prepare("
        INSERT INTO otp_codes (phone, code_hash, purpose, expires_at)
        VALUES (:phone, :hash, 'forgot', :exp)
    ")->execute([
        ':phone' => $phone,
        ':hash' => $hash,
        ':exp' => $expiresAt,
    ]);
} catch (Exception $e) {
    json_error('خطا در ذخیره کد', 500);
}

// =====================================================
// ارسال پیامک
// =====================================================
$smsResult = send_otp_sms($phone, (string)$otp, 'forgot');

// ذخیره در session که کاربر در حال فراموشی رمز است
$_SESSION['forgot_password_phone'] = $phone;
$_SESSION['forgot_password_started_at'] = time();

// Rate limits
rate_limit_increment('forgot_ip_' . $ip, 'forgot');
rate_limit_increment('forgot_phone_' . $phone, 'send');

// پاسخ
$response = [
    'status'   => 'success',
    'message'  => 'کد بازیابی به شماره شما ارسال شد',
    'phone'    => $phone,
    'redirect' => '/auth/verify.php?phone=' . urlencode($phone) . '&purpose=forgot',
];

$smsConfig = sms_config();
if (!empty($smsConfig['test_mode'])) {
    $response['test_otp'] = (string)$otp;
    $response['test_mode'] = true;
}

json_response($response);