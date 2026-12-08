<?php
/**
 * helpers/payment.php — توابع درگاه پرداخت
 * مسیر: public_html/helpers/payment.php
 */

/* ═══════════════════════════════════════════════════════
   LOAD CONFIG
═══════════════════════════════════════════════════════ */
if (!function_exists('payment_config')) {
    function payment_config(): array {
        static $config = null;
        if ($config === null) {
            $path = __DIR__ . '/../config/payment.php';
            $config = file_exists($path) ? require $path : [];
        }
        return $config;
    }
}

/* ═══════════════════════════════════════════════════════
   ZARINPAL ENDPOINTS
═══════════════════════════════════════════════════════ */
if (!function_exists('zarinpal_endpoints')) {
    function zarinpal_endpoints(): array {
        $cfg = payment_config();
        $zp = $cfg['zarinpal'] ?? [];
        $isSandbox = !empty($cfg['sandbox']);

        return [
            'request' => $isSandbox ? ($zp['sandbox_request'] ?? '') : ($zp['api_request'] ?? ''),
            'verify'  => $isSandbox ? ($zp['sandbox_verify'] ?? '')  : ($zp['api_verify']  ?? ''),
            'start'   => $isSandbox ? ($zp['sandbox_start'] ?? '')   : ($zp['start_pay']   ?? ''),
        ];
    }
}

/* ═══════════════════════════════════════════════════════
   HTTP POST (cURL)
═══════════════════════════════════════════════════════ */
if (!function_exists('zp_curl_post')) {
    function zp_curl_post(string $url, array $data): array {
        $payload = json_encode($data, JSON_UNESCAPED_UNICODE);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Content-Length: ' . strlen($payload),
            ],
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err      = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return ['ok' => false, 'error' => 'curl: ' . $err, 'http' => 0];
        }

        $json = json_decode($response, true);
        return [
            'ok'   => true,
            'http' => $httpCode,
            'body' => $json,
            'raw'  => $response,
        ];
    }
}

/* ═══════════════════════════════════════════════════════
   REQUEST PAYMENT
═══════════════════════════════════════════════════════ */
if (!function_exists('zarinpal_request')) {
    function zarinpal_request(
        int $amountToman,
        string $callback,
        string $description = '',
        string $email = '',
        string $mobile = '',
        ?string $orderId = null
    ): array {
        $cfg = payment_config();
        $merchantId = trim($cfg['zarinpal']['merchant_id'] ?? '');

        if ($merchantId === '' || strpos($merchantId, 'xxxx') !== false) {
            return ['ok' => false, 'error' => 'Merchant ID زرین‌پال تنظیم نشده است.'];
        }

        if ($amountToman <= 0) {
            return ['ok' => false, 'error' => 'مبلغ نامعتبر است.'];
        }

        $endpoints = zarinpal_endpoints();
        if (empty($endpoints['request'])) {
            return ['ok' => false, 'error' => 'آدرس API زرین‌پال تنظیم نشده.'];
        }

        $amountRial = $amountToman * 10;

        $metadata = [];
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $metadata['email'] = $email;
        }
        if ($mobile !== '' && preg_match('/^09\d{9}$/', $mobile)) {
            $metadata['mobile'] = $mobile;
        }
        if ($orderId !== null) {
            $metadata['order_id'] = $orderId;
        }

        $payload = [
            'merchant_id'  => $merchantId,
            'amount'       => $amountRial,
            'callback_url' => $callback,
            'description'  => $description ?: 'پرداخت سفارش',
        ];
        if (!empty($metadata)) {
            $payload['metadata'] = $metadata;
        }

        $res = zp_curl_post($endpoints['request'], $payload);

        if (!$res['ok']) {
            return ['ok' => false, 'error' => 'خطای ارتباط: ' . $res['error']];
        }

        $body = $res['body'] ?? null;

        if (!$body || !is_array($body)) {
            return ['ok' => false, 'error' => 'پاسخ نامعتبر از زرین‌پال', 'raw' => $res['raw'] ?? ''];
        }

        $data   = $body['data']   ?? [];
        $errors = $body['errors'] ?? null;

        $code = (int)($data['code'] ?? 0);

        if ($code === 100 && !empty($data['authority'])) {
            $url = $endpoints['start'] . $data['authority'];
            return [
                'ok'        => true,
                'authority' => $data['authority'],
                'url'       => $url,
                'code'      => $code,
                'raw'       => $body,
            ];
        }

        $errMsg = zarinpal_error_message($code, $errors);
        return [
            'ok'    => false,
            'error' => $errMsg,
            'code'  => $code,
            'raw'   => $body,
        ];
    }
}

/* ═══════════════════════════════════════════════════════
   VERIFY PAYMENT
═══════════════════════════════════════════════════════ */
if (!function_exists('zarinpal_verify')) {
    function zarinpal_verify(int $amountToman, string $authority): array {
        $cfg = payment_config();
        $merchantId = trim($cfg['zarinpal']['merchant_id'] ?? '');

        if ($merchantId === '' || $authority === '') {
            return ['ok' => false, 'error' => 'اطلاعات پرداخت ناقص است.'];
        }

        $endpoints = zarinpal_endpoints();
        $amountRial = $amountToman * 10;

        $payload = [
            'merchant_id' => $merchantId,
            'amount'      => $amountRial,
            'authority'   => $authority,
        ];

        $res = zp_curl_post($endpoints['verify'], $payload);

        if (!$res['ok']) {
            return ['ok' => false, 'error' => 'خطای ارتباط: ' . $res['error']];
        }

        $body = $res['body'] ?? null;

        if (!$body || !is_array($body)) {
            return ['ok' => false, 'error' => 'پاسخ نامعتبر از زرین‌پال', 'raw' => $res['raw'] ?? ''];
        }

        $data   = $body['data']   ?? [];
        $errors = $body['errors'] ?? null;

        $code = (int)($data['code'] ?? 0);

        if (($code === 100 || $code === 101) && !empty($data['ref_id'])) {
            return [
                'ok'        => true,
                'code'      => $code,
                'ref_id'    => (string)$data['ref_id'],
                'card_pan'  => $data['card_pan'] ?? '',
                'raw'       => $body,
            ];
        }

        $errMsg = zarinpal_error_message($code, $errors);
        return [
            'ok'    => false,
            'error' => $errMsg,
            'code'  => $code,
            'raw'   => $body,
        ];
    }
}

/* ═══════════════════════════════════════════════════════
   ERROR MESSAGES
═══════════════════════════════════════════════════════ */
if (!function_exists('zarinpal_error_message')) {
    function zarinpal_error_message(int $code, $errors = null): string {
        $map = [
            -9  => 'خطای اعتبارسنجی درخواست.',
            -10 => 'Merchant ID یا IP نامعتبر است.',
            -11 => 'درخواست مورد نظر یافت نشد.',
            -12 => 'امکان ویرایش درخواست وجود ندارد.',
            -15 => 'Merchant ID نامعتبر است.',
            -16 => 'سطح تأیید پذیرنده پایین‌تر از سطح نقره‌ای است.',
            -17 => 'درگاه پذیرنده محدود شده است.',
            -30 => 'پذیرنده اجازه دسترسی به سرویس تسویه را ندارد.',
            -31 => 'حساب بانکی تسویه به درستی ثبت نشده است.',
            -32 => 'مبلغ واردشده کمتر از حد مجاز است.',
            -33 => 'مبلغ واردشده بیش از حد مجاز است.',
            -34 => 'مبلغ واردشده بیش از سقف تراکنش است.',
            -40 => 'پارامترهای اضافی نامعتبر.',
            -50 => 'مبلغ پرداخت‌شده با مبلغ سفارش مطابقت ندارد.',
            -51 => 'پرداخت ناموفق بوده یا توسط کاربر لغو شده است.',
            -52 => 'خطای غیرمنتظره در فرآیند پرداخت.',
            -53 => 'پرداخت متعلق به این پذیرنده نیست.',
            -54 => 'درخواست مورد نظر آرشیو شده است.',
            100  => 'عملیات موفق.',
            101  => 'عملیات قبلاً با موفقیت انجام شده است.',
        ];

        if (isset($map[$code])) {
            return $map[$code];
        }

        if (is_array($errors) && !empty($errors['message'])) {
            return (string)$errors['message'];
        }

        if (is_string($errors) && $errors !== '') {
            return $errors;
        }

        return 'خطای ناشناخته (کد: ' . $code . ')';
    }
}

/* ═══════════════════════════════════════════════════════
   LOG PAYMENT
═══════════════════════════════════════════════════════ */
if (!function_exists('payment_log')) {
    function payment_log(
        ?int $orderId,
        ?string $orderCode,
        string $gateway,
        ?string $authority,
        ?string $refId,
        ?int $amount,
        string $status,
        $requestData = null,
        $responseData = null
    ): void {
        global $pdo;
        try {
            $stmt = $pdo->prepare("
                INSERT INTO payment_logs
                    (order_id, order_code, gateway, authority, ref_id, amount, status, request_data, response_data, ip)
                VALUES
                    (:oid, :ocode, :gw, :auth, :ref, :amt, :st, :req, :res, :ip)
            ");
            $stmt->execute([
                ':oid'    => $orderId,
                ':ocode'  => $orderCode,
                ':gw'     => $gateway,
                ':auth'   => $authority,
                ':ref'    => $refId,
                ':amt'    => $amount,
                ':st'     => $status,
                ':req'    => $requestData ? json_encode($requestData, JSON_UNESCAPED_UNICODE) : null,
                ':res'    => $responseData ? json_encode($responseData, JSON_UNESCAPED_UNICODE) : null,
                ':ip'     => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Exception $e) {
            // نادیده بگیر
        }
    }
}

/* ═══════════════════════════════════════════════════════
   PAYMENT URL FOR ORDER
═══════════════════════════════════════════════════════ */
if (!function_exists('payment_start_url')) {
    function payment_start_url(int $orderId): string {
        return '/payment/start.php?order=' . $orderId;
    }
}