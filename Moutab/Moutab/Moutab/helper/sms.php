<?php
/**
 * helpers/sms.php
 * ارسال پیامک (چند پنل)
 */

function sms_config(): array {
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config/sms.php';
    }
    return $config;
}

/**
 * ارسال پیامک
 * @return array ['success' => bool, 'message' => string]
 */
function send_sms(string $phone, string $message): array {
    $config = sms_config();
    
    // حالت تست
    if ($config['test_mode']) {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        
        @file_put_contents(
            $logDir . '/sms.log',
            date('Y-m-d H:i:s') . " | TO: $phone | MSG: $message" . PHP_EOL,
            FILE_APPEND
        );
        
        return ['success' => true, 'message' => 'پیامک در حالت تست ارسال شد (کد: ' . $config['test_code'] . ')'];
    }
    
    // ارسال واقعی
    switch ($config['provider']) {
        case 'kavenegar':
            return send_sms_kavenegar($phone, $message, $config['kavenegar']);
        case 'melipayamak':
            return send_sms_melipayamak($phone, $message, $config['melipayamak']);
        case 'smsir':
            return send_sms_smsir($phone, $message, $config['smsir']);
        default:
            return ['success' => false, 'message' => 'پنل پیامک تعیین نشده'];
    }
}

function send_sms_kavenegar(string $phone, string $message, array $cfg): array {
    if (empty($cfg['api_key']) || $cfg['api_key'] === 'YOUR_KAVENEGAR_API_KEY') {
        return ['success' => false, 'message' => 'API Key کاوه‌نگار تنظیم نشده'];
    }
    
    $url = 'https://api.kavenegar.com/v1/' . $cfg['api_key'] . '/sms/send.json';
    
    $data = [
        'receptor' => $phone,
        'sender' => $cfg['sender'] ?? '',
        'message' => $message,
    ];
    
    $ch = curl_init($url . '?' . http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    
    if ($err) {
        return ['success' => false, 'message' => 'خطای اتصال: ' . $err];
    }
    
    if ($httpCode === 200) {
        $json = json_decode($response, true);
        if (isset($json['return']['status']) && $json['return']['status'] === 200) {
            return ['success' => true, 'message' => 'پیامک ارسال شد'];
        }
        return ['success' => false, 'message' => $json['return']['message'] ?? 'خطای ناشناخته'];
    }
    
    return ['success' => false, 'message' => 'خطای HTTP: ' . $httpCode];
}

function send_sms_melipayamak(string $phone, string $message, array $cfg): array {
    if (empty($cfg['username'])) {
        return ['success' => false, 'message' => 'اطلاعات ملی پیامک تنظیم نشده'];
    }
    
    $url = 'https://rest.payamak-panel.com/api/SendSMS/SendSMS';
    
    $data = [
        'username' => $cfg['username'],
        'password' => $cfg['password'],
        'to' => $phone,
        'from' => $cfg['sender'],
        'text' => $message,
        'isflash' => false,
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode === 200) {
        $json = json_decode($response, true);
        if (isset($json['RetStatus']) && $json['RetStatus'] === 1) {
            return ['success' => true, 'message' => 'پیامک ارسال شد'];
        }
        return ['success' => false, 'message' => $json['StrRetStatus'] ?? 'خطا'];
    }
    
    return ['success' => false, 'message' => 'خطای HTTP: ' . $httpCode];
}

function send_sms_smsir(string $phone, string $message, array $cfg): array {
    return ['success' => false, 'message' => 'SMS.ir هنوز پیاده‌سازی نشده'];
}

/**
 * ارسال کد OTP
 */
function send_otp_sms(string $phone, string $code, string $purpose = 'verify'): array {
    $messages = [
        'signup' => "کد ثبت‌نام شما: $code\nمعتبر به مدت ۲ دقیقه",
        'login' => "کد ورود شما: $code\nمعتبر به مدت ۲ دقیقه",
        'forgot' => "کد بازیابی رمز عبور: $code\nمعتبر به مدت ۲ دقیقه",
        'verify' => "کد تأیید شما: $code\nمعتبر به مدت ۲ دقیقه",
    ];
    
    $message = $messages[$purpose] ?? "کد تأیید شما: $code";
    
    return send_sms($phone, $message);
}