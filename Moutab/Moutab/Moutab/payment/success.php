<?php
/**
 * payment/success.php — صفحه موفقیت پرداخت
 */
require_once __DIR__ . '/../config/init.php';

$orderId = (int)($_GET['order'] ?? 0);
if ($orderId <= 0) {
    header('Location: /');
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, order_code, customer_name, total_amount, ref_id, card_pan, paid_at, status
    FROM orders
    WHERE id = :id
    LIMIT 1
");
$stmt->execute([':id' => $orderId]);
$order = $stmt->fetch();

if (!$order || $order['status'] !== 'paid') {
    header('Location: /');
    exit;
}

$pageTitle = 'پرداخت موفق | آرایشی';
?>
<!doctype html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#b32a65">
<title><?= e($pageTitle) ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">

<?php
$cssFiles = ['base', 'header', 'cart', 'footer', 'responsive'];
foreach ($cssFiles as $file) {
    $p = __DIR__ . '/../assets/css/' . $file . '.css';
    if (file_exists($p)) {
        echo '<link rel="stylesheet" href="/assets/css/' . $file . '.css?v=' . filemtime($p) . '">' . PHP_EOL;
    }
}
?>
<style>
.pay-success-wrap{max-width:620px;margin:60px auto;padding:0 20px}
.pay-card{background:#fff;border:1px solid #eee7ec;border-radius:24px;padding:50px 34px 36px;text-align:center;box-shadow:0 20px 60px -20px rgba(179,42,101,.2)}
[data-theme="dark"] .pay-card{background:#1e1b22;border-color:#2a242f}
.pay-check{width:90px;height:90px;margin:0 auto 22px;background:linear-gradient(135deg,#27ae60,#16a085);color:#fff;border-radius:50%;display:grid;place-items:center;font-size:3rem;font-weight:900;box-shadow:0 16px 32px -10px rgba(39,174,96,.5);animation:pop .6s cubic-bezier(.25,.1,.25,1)}
@keyframes pop{0%{transform:scale(0)}60%{transform:scale(1.15)}100%{transform:scale(1)}}
.pay-card h1{margin:0 0 8px;font-size:1.55rem;font-weight:900;color:#1f1a1e}
[data-theme="dark"] .pay-card h1{color:#f8f4f7}
.pay-card .sub{color:#7a7080;font-size:.95rem;margin:0 0 28px}
.pay-details{background:#faf5f8;border-radius:16px;padding:22px;margin-bottom:26px;text-align:right}
[data-theme="dark"] .pay-details{background:#191620}
.pay-row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px dashed #eee7ec;font-size:.9rem;gap:14px}
[data-theme="dark"] .pay-row{border-color:#2a242f}
.pay-row:last-child{border-bottom:0;padding-bottom:0}
.pay-row:first-child{padding-top:0}
.pay-label{color:#7a7080;font-weight:600}
.pay-value{font-weight:800;color:#1f1a1e;font-feature-settings:"ss02";direction:ltr;text-align:left}
[data-theme="dark"] .pay-value{color:#f8f4f7}
.pay-value.ref{color:#b32a65;font-family:ui-monospace,monospace;letter-spacing:1px}
.pay-actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
.pay-btn{display:inline-flex;align-items:center;justify-content:center;padding:13px 28px;background:#b32a65;color:#fff;text-decoration:none;border-radius:12px;font-weight:800;font-size:.92rem;transition:.25s;border:0;cursor:pointer;font-family:inherit}
.pay-btn:hover{background:#9a2457;transform:translateY(-2px);box-shadow:0 12px 24px -10px rgba(179,42,101,.5)}
.pay-btn.alt{background:transparent;color:#b32a65;border:1.5px solid #b32a65}
.pay-btn.alt:hover{background:#b32a65;color:#fff}
.pay-note{margin-top:26px;padding-top:22px;border-top:1px solid #eee7ec;font-size:.82rem;color:#7a7080;line-height:1.9}
[data-theme="dark"] .pay-note{border-color:#2a242f}
@media(max-width:560px){
  .pay-card{padding:36px 22px 28px;border-radius:20px}
  .pay-check{width:72px;height:72px;font-size:2.4rem;margin-bottom:18px}
  .pay-card h1{font-size:1.2rem}
  .pay-card .sub{font-size:.85rem}
  .pay-details{padding:16px}
  .pay-row{font-size:.82rem;padding:8px 0}
  .pay-actions{flex-direction:column}
  .pay-btn{width:100%}
}
</style>
</head>
<body>

<a href="#main" class="skip-link">رفتن به محتوای اصلی</a>

<?php include __DIR__ . '/../components/header.php'; ?>

<main id="main">
<div class="pay-success-wrap">

    <div class="pay-card">
        <div class="pay-check">✓</div>

        <h1>پرداخت با موفقیت انجام شد</h1>
        <p class="sub">سفارش شما در حال آماده‌سازی است. همکاران ما به‌زودی با شما تماس می‌گیرند.</p>

        <div class="pay-details">
            <div class="pay-row">
                <span class="pay-label">کد سفارش</span>
                <span class="pay-value ref"><?= e($order['order_code']) ?></span>
            </div>

            <?php if (!empty($order['ref_id'])): ?>
                <div class="pay-row">
                    <span class="pay-label">شماره پیگیری پرداخت</span>
                    <span class="pay-value ref"><?= e($order['ref_id']) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($order['card_pan'])): ?>
                <div class="pay-row">
                    <span class="pay-label">کارت پرداخت</span>
                    <span class="pay-value"><?= e($order['card_pan']) ?></span>
                </div>
            <?php endif; ?>

            <div class="pay-row">
                <span class="pay-label">مبلغ پرداخت</span>
                <span class="pay-value">
                    <?= number_format((int)$order['total_amount']) ?>
                    <span style="font-size:.75rem;font-weight:500;color:#7a7080">تومان</span>
                </span>
            </div>

            <?php if (!empty($order['paid_at'])): ?>
                <div class="pay-row">
                    <span class="pay-label">زمان پرداخت</span>
                    <span class="pay-value">
                        <?= e(date('Y/m/d H:i', strtotime($order['paid_at']))) ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>

        <div class="pay-actions">
            <a href="/auth/account.php?tab=orders" class="pay-btn">
                پیگیری سفارش
            </a>
            <a href="/products.php" class="pay-btn alt">
                ادامه خرید
            </a>
        </div>

        <div class="pay-note">
            📧 رسید پرداخت به ایمیل شما ارسال خواهد شد<br>
            📞 در صورت هرگونه سوال با پشتیبانی تماس بگیرید
        </div>
    </div>

</div>
</main>

<?php include __DIR__ . '/../components/footer.php'; ?>

<?php
$jsFiles = ['theme', 'menu'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/../assets/js/' . $file . '.js';
    if (file_exists($p)) {
        echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
    }
}
?>
</body>
</html>