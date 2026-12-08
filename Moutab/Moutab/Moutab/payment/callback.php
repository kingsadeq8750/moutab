<?php
/**
 * payment/callback.php — بازگشت از درگاه
 * مسیر: public_html/payment/callback.php
 */
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../helpers/payment.php';

/* ═══════ پارامترها ═══════ */
$status    = $_GET['Status']    ?? '';       // OK یا NOK
$authority = $_GET['Authority'] ?? '';       // authority برگشتی
$orderId   = (int)($_GET['order'] ?? 0);     // اختیاری — از URL خودمون

/* ═══════ پیدا کردن سفارش با authority ═══════ */
$order = null;

if ($authority !== '') {
    $stmt = $pdo->prepare("
        SELECT * FROM orders
        WHERE authority = :auth
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->execute([':auth' => $authority]);
    $order = $stmt->fetch();
}

/* اگه با authority پیدا نشد، با order_id امتحان کن */
if (!$order && $orderId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();
}

if (!$order) {
    $pageTitle = 'خطا در پرداخت';
    render_error('سفارش یافت نشد. لطفاً با پشتیبانی تماس بگیرید.', $pageTitle);
    exit;
}

/* ═══════ چک تکراری ═══════ */
if ($order['status'] === 'paid') {
    header('Location: /payment/success.php?order=' . (int)$order['id']);
    exit;
}

/* ═══════ بررسی وضعیت از زرین‌پال ═══════ */
if ($status !== 'OK' || $authority === '') {
    /* پرداخت لغو شد یا ناموفق */

    try {
        $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = :id AND status = 'pending'")
            ->execute([':id' => $order['id']]);
    } catch (Exception $e) {}

    payment_log(
        (int)$order['id'],
        $order['order_code'],
        'zarinpal',
        $authority,
        null,
        (int)$order['total_amount'],
        'cancelled',
        ['status' => $status],
        null
    );

    header('Location: /payment/failed.php?order=' . (int)$order['id'] . '&reason=cancelled');
    exit;
}

/* ═══════ تأیید پرداخت ═══════ */
$amount = (int)$order['total_amount'];
$verify = zarinpal_verify($amount, $authority);

/* ═══════ لاگ ═══════ */
payment_log(
    (int)$order['id'],
    $order['order_code'],
    'zarinpal',
    $authority,
    $verify['ref_id'] ?? null,
    $amount,
    $verify['ok'] ? 'verify_ok' : 'verify_failed',
    ['authority' => $authority, 'amount' => $amount],
    $verify['raw'] ?? ['error' => $verify['error'] ?? '']
);

/* ═══════ بررسی نتیجه ═══════ */
if (!$verify['ok']) {
    try {
        $pdo->prepare("UPDATE orders SET status = 'failed' WHERE id = :id")
            ->execute([':id' => $order['id']]);
    } catch (Exception $e) {}

    header('Location: /payment/failed.php?order=' . (int)$order['id'] . '&reason=verify_failed');
    exit;
}

/* ═══════ پرداخت موفق ═══════ */
try {
    $pdo->beginTransaction();

    /* آپدیت سفارش */
    $pdo->prepare("
        UPDATE orders
        SET status = 'paid',
            ref_id = :ref,
            card_pan = :pan,
            paid_at = NOW()
        WHERE id = :id
    ")->execute([
        ':ref' => $verify['ref_id'],
        ':pan' => $verify['card_pan'] ?? '',
        ':id'  => (int)$order['id'],
    ]);

    /* کاهش موجودی محصولات */
    try {
        $items = $pdo->prepare("
            SELECT product_id, quantity FROM order_items WHERE order_id = :oid
        ");
        $items->execute([':oid' => (int)$order['id']]);
        $rows = $items->fetchAll(PDO::FETCH_ASSOC);

        $decStmt = $pdo->prepare("
            UPDATE products
            SET stock = GREATEST(0, stock - :q)
            WHERE id = :pid
        ");
        foreach ($rows as $row) {
            $decStmt->execute([
                ':q'   => (int)$row['quantity'],
                ':pid' => (int)$row['product_id'],
            ]);
        }
    } catch (Exception $e) {
        /* ادامه بده حتی اگه کاهش موجودی خطا داد */
    }

    $pdo->commit();

    /* ذخیره ref_id توی session برای نمایش */
    $_SESSION['last_order_code']  = $order['order_code'];
    $_SESSION['last_payment_ref'] = $verify['ref_id'];

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    /* حتی اگه خطا داد، پرداخت انجام شده — کاربر رو ببر به success */
}

/* ═══════ رفتن به صفحه موفقیت ═══════ */
header('Location: /payment/success.php?order=' . (int)$order['id']);
exit;


/* ═══════════════════════════════════════════════════════
   HELPER: نمایش خطا
═══════════════════════════════════════════════════════ */
function render_error(string $message, string $title): void {
    http_response_code(400);
    ?>
    <!doctype html>
    <html lang="fa" dir="rtl">
    <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> | آرایشی</title>
    <style>
    body{font-family:Tahoma,Arial,sans-serif;background:linear-gradient(135deg,#fdf5f8,#fff);min-height:100vh;display:grid;place-items:center;padding:24px;margin:0;text-align:center}
    .box{max-width:520px;background:#fff;padding:40px 30px;border-radius:20px;box-shadow:0 20px 60px rgba(179,42,101,.15);border:1px solid #eee7ec}
    .icon{font-size:4rem;margin-bottom:16px}
    h1{margin:0 0 12px;font-size:1.3rem;color:#1f1a1e}
    p{color:#7a7080;line-height:1.9;margin:0 0 24px}
    a{display:inline-block;padding:11px 24px;background:#b32a65;color:#fff;text-decoration:none;border-radius:10px;font-weight:800;font-size:.9rem}
    </style>
    </head>
    <body>
        <div class="box">
            <div class="icon">⚠️</div>
            <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <a href="/">بازگشت به فروشگاه</a>
        </div>
    </body>
    </html>
    <?php
}