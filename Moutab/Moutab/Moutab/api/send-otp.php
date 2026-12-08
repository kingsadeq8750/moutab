<?php
/**
 * api/send-otp.php
 * ارسال مجدد کد تأیید (Resend OTP)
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
$purpose = $input['purpose'] ?? 'signup';

// اعتبارسنجی
if (!validate_iranian_phone($phone)) {
    json_error('شماره موبایل نامعتبر است', 422);
}

if (!in_array($purpose, ['signup', 'login', 'forgot'])) {
    json_error('نوع درخواست نامعتبر است', 422);
}

// =====================================================
// Rate Limiting - حداکثر ۳ درخواست در ۱۵ دقیقه
// =====================================================
$key = 'otp_' . $phone . '_' . $purpose;

if (!rate_limit_check($key, 'send', 3, 900)) {
    $remaining = rate_limit_remaining($key, 'send');
    $minutes = ceil($remaining / 60);
    json_error(
        'تعداد درخواست‌های شما زیاد است. لطفاً ' . $minutes . ' دقیقه دیگر تلاش کنید.',
        429
    );
}

// =====================================================
// تولید و ذخیره کد جدید
// =====================================================

// پاک کردن کدهای قبلی
try {
    $pdo->prepare("DELETE FROM otp_codes WHERE phone = :phone AND purpose = :purpose AND verified = 0")
        ->execute([':phone' => $phone, ':purpose' => $purpose]);
} catch (Exception $e) {}

$otp = random_int(100000, 999999);
$hash = password_hash((string)$otp, PASSWORD_DEFAULT);
$expiresAt = date('Y-m-d H:i:s', time() + 120);

try {
    $stmt = $pdo->prepare("
        INSERT INTO otp_codes (phone, code_hash, purpose, expires_at)
        VALUES (:phone, :hash, :purpose, :exp)
    ");
    $stmt->execute([
        ':phone' => $phone,
        ':hash' => $hash,
        ':purpose' => $purpose,
        ':exp' => $expiresAt,
    ]);
} catch (Exception $e) {
    json_error('خطا در ذخیره کد', 500);
}

// ارسال پیامک
$smsResult = send_otp_sms($phone, (string)$otp, $purpose);

// ثبت درخواست
rate_limit_increment($key, 'send');

// پاسخ
$response = [
    'status' => 'success',
    'message' => 'کد تأیید ارسال شد',
    'expires_in' => 120,
];

$smsConfig = sms_config();
if (!empty($smsConfig['test_mode'])) {
    $response['test_otp'] = (string)$otp;
    $response['test_mode'] = true;
}

json_response($response);