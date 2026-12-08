<?php
/**
 * track-order.php — پیگیری سفارش
 */
require_once __DIR__ . '/config/init.php';

$pageTitle = 'پیگیری سفارش | آرایشی';
$pageDesc  = 'وضعیت سفارش خود را با کد پیگیری مشاهده کنید';

$code = trim($_GET['code'] ?? '');
$order = null;
$error = '';
$searched = false;

if ($code !== '') {
    $searched = true;
    try {
        $stmt = $pdo->prepare("
            SELECT id, order_code, customer_name, total_amount, status, created_at
            FROM orders
            WHERE order_code = :c
            LIMIT 1
        ");
        $stmt->execute([':c' => $code]);
        $order = $stmt->fetch() ?: null;

        if (!$order) {
            $error = 'سفارشی با این کد پیگیری یافت نشد.';
        }
    } catch (Exception $e) {
        $error = 'خطا در جستجو. لطفاً دوباره تلاش کنید.';
    }
}

/* نقشه وضعیت */
function track_status(string $s): array {
    $map = [
        'pending'    => ['label' => 'در انتظار پرداخت', 'color' => '#f39c12', 'bg' => '#fff5e1'],
        'paid'       => ['label' => 'پرداخت شده',        'color' => '#1a7a3f', 'bg' => '#e8f8ee'],
        'processing' => ['label' => 'در حال آماده‌سازی','color' => '#2980b9', 'bg' => '#e3f0f8'],
        'shipped'    => ['label' => 'ارسال شده',         'color' => '#3498db', 'bg' => '#e3f0fa'],
        'delivered'  => ['label' => 'تحویل داده شده',    'color' => '#16a085', 'bg' => '#d9f2ec'],
        'cancelled'  => ['label' => 'لغو شده',           'color' => '#c0392b', 'bg' => '#fee'],
    ];
    return $map[$s] ?? ['label' => $s, 'color' => '#7a7080', 'bg' => '#f0f0f0'];
}

function track_date($datetime) {
    if (!$datetime) return '';
    $ts = strtotime($datetime);
    if (!$ts) return '';
    $months = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور',
               'مهر','آبان','آذر','دی','بهمن','اسفند'];
    return date('d', $ts) . ' ' . $months[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
}
?>
<!doctype html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#b32a65">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<meta name="robots" content="noindex, follow">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">
<?php
$cssFiles = ['base', 'header', 'static-pages', 'footer', 'responsive'];
foreach ($cssFiles as $file) {
    $p = __DIR__ . '/assets/css/' . $file . '.css';
    if (file_exists($p)) echo '<link rel="stylesheet" href="/assets/css/' . $file . '.css?v=' . filemtime($p) . '">' . PHP_EOL;
}
?>
</head>
<body>
<a href="#main" class="skip-link">رفتن به محتوای اصلی</a>
<?php include __DIR__ . '/components/header.php'; ?>

<main id="main">

<section class="sp-hero">
    <div class="sp-hero-inner">
        <span class="sp-hero-tag">📦 پیگیری لحظه‌ای</span>
        <h1>پیگیری سفارش</h1>
        <p>کد پیگیری سفارش خود را وارد کنید تا وضعیت آن را مشاهده کنید</p>
    </div>
</section>

<div class="sp-page">
    <div class="sp-inner-narrow">
        <nav class="sp-breadcrumb">
            <a href="/index.php">خانه</a><span>/</span>
            <span class="current">پیگیری سفارش</span>
        </nav>

        <form method="get" class="sp-track-form">
            <h2>کد پیگیری خود را وارد کنید</h2>
            <p class="sub">کد پیگیری هنگام ثبت سفارش به شما داده شده است</p>

            <div class="sp-track-input">
                <input type="text" name="code" value="<?= e($code) ?>"
                       placeholder="ORD-20251005-A1B2C3"
                       dir="ltr" required autofocus>
                <button type="submit">پیگیری</button>
            </div>

            <?php if ($error): ?>
                <div class="sp-alert error is-visible" style="display:block">⚠ <?= e($error) ?></div>
            <?php endif; ?>
        </form>

        <?php if ($order):
            $st = track_status($order['status'] ?? 'pending');
        ?>
            <div class="sp-order-result is-visible" style="display:block">
                <div class="sp-order-head">
                    <div>
                        <div class="sp-info-label">کد سفارش</div>
                        <div class="sp-order-code"><?= e($order['order_code']) ?></div>
                    </div>
                    <span class="sp-order-status"
                          style="background:<?= $st['bg'] ?>;color:<?= $st['color'] ?>">
                        <?= e($st['label']) ?>
                    </span>
                </div>

                <div class="sp-order-info">
                    <div class="sp-order-info-item">
                        <div class="sp-order-info-label">نام گیرنده</div>
                        <div class="sp-order-info-value"><?= e($order['customer_name'] ?? '-') ?></div>
                    </div>
                    <div class="sp-order-info-item">
                        <div class="sp-order-info-label">مبلغ کل</div>
                        <div class="sp-order-info-value">
                            <?= number_format((int)$order['total_amount']) ?> تومان
                        </div>
                    </div>
                    <div class="sp-order-info-item">
                        <div class="sp-order-info-label">تاریخ ثبت</div>
                        <div class="sp-order-info-value">
                            <?= e(track_date($order['created_at'] ?? '')) ?>
                        </div>
                    </div>
                    <div class="sp-order-info-item">
                        <div class="sp-order-info-label">وضعیت فعلی</div>
                        <div class="sp-order-info-value" style="color:<?= $st['color'] ?>">
                            <?= e($st['label']) ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif ($searched && !$error): ?>
            <div class="sp-order-result"></div>
        <?php endif; ?>

        <div class="sp-cta" style="margin-top:40px">
            <h3>مشکل داری؟</h3>
            <p>اگه کد پیگیری رو گم کردی یا سوالی داری، با پشتیبانی تماس بگیر.</p>
            <a href="/contact.php" class="sp-cta-btn">تماس با ما</a>
        </div>

    </div>
</div>

</main>

<?php include __DIR__ . '/components/footer.php'; ?>
<?php
$jsFiles = ['theme', 'menu'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/assets/js/' . $file . '.js';
    if (file_exists($p)) echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
}
?>
</body>
</html>