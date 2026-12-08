<?php
/**
 * payment/failed.php — صفحه ناموفق
 */
require_once __DIR__ . '/../config/init.php';

$orderId = (int)($_GET['order'] ?? 0);
$reason  = $_GET['reason'] ?? '';

$order = null;
if ($orderId > 0) {
    $stmt = $pdo->prepare("SELECT id, order_code, total_amount, status FROM orders WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();
}

$messages = [
    'cancelled'     => 'پرداخت توسط شما لغو شد یا ناموفق بود.',
    'verify_failed' => 'تأیید پرداخت از سمت درگاه انجام نشد.',
];
$message = $messages[$reason] ?? 'متأسفانه پرداخت شما انجام نشد.';

$pageTitle = 'پرداخت ناموفق | آرایشی';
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
.pay-fail-wrap{max-width:560px;margin:60px auto;padding:0 20px}
.pay-fail-card{background:#fff;border:1px solid #eee7ec;border-radius:24px;padding:50px 34px 36px;text-align:center;box-shadow:0 20px 60px -20px rgba(192,57,43,.2)}
[data-theme="dark"] .pay-fail-card{background:#1e1b22;border-color:#2a242f}
.pay-fail-icon{width:90px;height:90px;margin:0 auto 22px;background:linear-gradient(135deg,#e74c3c,#c0392b);color:#fff;border-radius:50%;display:grid;place-items:center;font-size:3rem;font-weight:900;box-shadow:0 16px 32px -10px rgba(231,76,60,.5);animation:pop .6s cubic-bezier(.25,.1,.25,1)}
@keyframes pop{0%{transform:scale(0)}60%{transform:scale(1.15)}100%{transform:scale(1)}}
.pay-fail-card h1{margin:0 0 12px;font-size:1.4rem;font-weight:900;color:#1f1a1e}
[data-theme="dark"] .pay-fail-card h1{color:#f8f4f7}
.pay-fail-card p{color:#7a7080;line-height:1.9;margin:0 0 26px;font-size:.92rem}
.pay-fail-code{display:inline-block;padding:8px 18px;background:#faf5f8;border-radius:10px;font-family:ui-monospace,monospace;color:#b32a65;font-weight:700;margin-bottom:24px;letter-spacing:1px;direction:ltr;font-size:.85rem}
.pay-fail-actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
.pay-fail-btn{display:inline-flex;align-items:center;justify-content:center;padding:13px 28px;background:#b32a65;color:#fff;text-decoration:none;border-radius:12px;font-weight:800;font-size:.92rem;transition:.25s}
.pay-fail-btn:hover{background:#9a2457;transform:translateY(-2px);box-shadow:0 12px 24px -10px rgba(179,42,101,.5)}
.pay-fail-btn.alt{background:transparent;color:#7a7080;border:1.5px solid #eee7ec}
.pay-fail-btn.alt:hover{background:#faf5f8;color:#1f1a1e;border-color:#b32a65}
@media(max-width:560px){
  .pay-fail-card{padding:36px 22px 28px}
  .pay-fail-icon{width:72px;height:72px;font-size:2.4rem}
  .pay-fail-card h1{font-size:1.15rem}
  .pay-fail-actions{flex-direction:column}
  .pay-fail-btn{width:100%}
}
</style>
</head>
<body>

<a href="#main" class="skip-link">رفتن به محتوای اصلی</a>

<?php include __DIR__ . '/../components/header.php'; ?>

<main id="main">
<div class="pay-fail-wrap">

    <div class="pay-fail-card">
        <div class="pay-fail-icon">×</div>

        <h1>پرداخت انجام نشد</h1>
        <p><?= e($message) ?></p>

        <?php if ($order): ?>
            <div class="pay-fail-code"><?= e($order['order_code']) ?></div>
        <?php endif; ?>

        <div class="pay-fail-actions">
            <?php if ($order): ?>
                <a href="/payment/start.php?order=<?= (int)$order['id'] ?>" class="pay-fail-btn">
                    تلاش دوباره برای پرداخت
                </a>
            <?php endif; ?>
            <a href="/cart.php" class="pay-fail-btn alt">بازگشت به سبد خرید</a>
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