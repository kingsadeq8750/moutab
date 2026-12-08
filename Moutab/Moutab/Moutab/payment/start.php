<?php
/**
 * payment/start.php — شروع پرداخت
 * مسیر: public_html/payment/start.php
 */
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../helpers/payment.php';

/* ═══════ چک تنظیمات ═══════ */
$cfg = payment_config();
if (!empty($cfg['maintenance'])) {
    die('درگاه پرداخت موقتاً غیرفعال است. لطفاً بعداً تلاش کنید.');
}

/* ═══════ پارامتر ═══════ */
$orderId = (int)($_GET['order'] ?? 0);
if ($orderId <= 0) {
    header('Location: /cart.php');
    exit;
}

/* ═══════ دریافت سفارش ═══════ */
$stmt = $pdo->prepare("
    SELECT id, order_code, customer_name, customer_phone, customer_email,
           total_amount, status, authority
    FROM orders
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    die('سفارش یافت نشد.');
}

/* ═══════ چک وضعیت ═══════ */
if ($order['status'] === 'paid') {
    header('Location: /payment/callback.php?already=1&order=' . $orderId);
    exit;
}

if (!in_array($order['status'], ['pending', 'failed'], true)) {
    die('این سفارش قابل پرداخت نیست.');
}

/* ═══════ چک مالکیت (اگر لاگین هست) ═══════ */
$currentUser = function_exists('auth_user') ? auth_user() : null;
if ($currentUser) {
    $checkStmt = $pdo->prepare("SELECT user_id FROM orders WHERE id = :id");
    $checkStmt->execute([':id' => $orderId]);
    $orderUserId = $checkStmt->fetchColumn();

    /* اگه سفارش مال این کاربر نیست و کاربر ادمین نیست، بلاک کن */
    if ($orderUserId && (int)$orderUserId !== (int)$currentUser['id']) {
        die('شما به این سفارش دسترسی ندارید.');
    }
}

$amount = (int)$order['total_amount'];
if ($amount <= 0) {
    die('مبلغ سفارش نامعتبر است.');
}

/* ═══════ درخواست پرداخت ═══════ */
$description = 'پرداخت سفارش ' . $order['order_code'];
$callback    = $cfg['callback_url'] ?? 'https://moutab.ir/payment/callback.php';

$result = zarinpal_request(
    $amount,
    $callback,
    $description,
    $order['customer_email'] ?? '',
    $order['customer_phone'] ?? '',
    $order['order_code']
);

/* ═══════ لاگ ═══════ */
payment_log(
    $orderId,
    $order['order_code'],
    'zarinpal',
    $result['authority'] ?? null,
    null,
    $amount,
    $result['ok'] ? 'request_ok' : 'request_failed',
    ['amount' => $amount, 'callback' => $callback],
    $result['raw'] ?? ['error' => $result['error'] ?? '']
);

/* ═══════ بررسی نتیجه ═══════ */
if (!$result['ok']) {
    /* خطا → برگردون به checkout با پیام */
    $_SESSION['payment_error'] = $result['error'] ?? 'خطا در ارتباط با درگاه پرداخت';
    header('Location: /checkout.php?order=' . $orderId . '&error=1');
    exit;
}

/* ═══════ ذخیره authority ═══════ */
try {
    $pdo->prepare("
        UPDATE orders
        SET authority = :auth, payment_gateway = 'zarinpal'
        WHERE id = :id
    ")->execute([
        ':auth' => $result['authority'],
        ':id'   => $orderId,
    ]);
} catch (Exception $e) {
    /* ادامه بده — مهم اینه که redirect بشه */
}

/* ═══════ ریدایرکت به زرین‌پال ═══════ */
header('Location: ' . $result['url']);
exit;