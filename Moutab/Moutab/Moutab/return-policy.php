<?php
require_once __DIR__ . '/config/init.php';
$pageTitle = 'رویه بازگشت کالا | آرایشی';
$pageDesc  = 'شرایط و مراحل بازگشت کالا به فروشگاه آرایشی';
?>
<!doctype html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#b32a65">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<meta name="robots" content="index, follow">
<link rel="canonical" href="https://moutab.ir/return-policy.php">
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
        <span class="sp-hero-tag">↩ رضایت شما مهمه</span>
        <h1>رویه بازگشت کالا</h1>
        <p>اگر از خرید خود راضی نبودید، تا ۷ روز فرصت بازگشت دارید</p>
    </div>
</section>

<div class="sp-page">
    <div class="sp-inner-narrow">
        <nav class="sp-breadcrumb">
            <a href="/index.php">خانه</a><span>/</span>
            <span class="current">رویه بازگشت</span>
        </nav>

        <div class="sp-content">
            <h2>شرایط بازگشت کالا</h2>
            <p>طبق قوانین فروشگاه آرایشی، شما می‌توانید تا ۷ روز پس از دریافت کالا، درخواست بازگشت ثبت کنید، به شرط رعایت موارد زیر:</p>
            <ul>
                <li>کالا در بسته‌بندی اصلی و پلمپ باشد</li>
                <li>محصول استفاده نشده باشد</li>
                <li>تمام متعلقات (جعبه، برچسب، لوازم جانبی) موجود باشد</li>
                <li>فاکتور خرید همراه کالا باشد</li>
            </ul>

            <h2>کالاهای غیرقابل بازگشت</h2>
            <p>موارد زیر امکان بازگشت ندارند:</p>
            <ul>
                <li>محصولات بهداشتی که پلمپ آن‌ها باز شده (رژ لب، ریمل، کرم و ...)</li>
                <li>محصولات سفارشی یا شخصی‌سازی‌شده</li>
                <li>محصولات حراجی و تخفیف‌دار نهایی</li>
            </ul>

            <h2>مراحل بازگشت</h2>
            <ol>
                <li>با پشتیبانی تماس بگیرید یا از حساب کاربری درخواست ثبت کنید.</li>
                <li>پس از تأیید، کالا را با بسته‌بندی ایمن ارسال کنید.</li>
                <li>پس از دریافت و بررسی، مبلغ به حساب شما بازگردانده می‌شود.</li>
            </ol>

            <h2>زمان بازگشت وجه</h2>
            <p>پس از تأیید بازگشت، مبلغ حداکثر تا ۷۲ ساعت کاری به حساب شما بازگردانده می‌شود.</p>

            <h2>هزینه ارسال بازگشت</h2>
            <p>در صورت ایراد کالا از طرف ما، هزینه ارسال بازگشت به عهده ماست. در غیر این صورت هزینه ارسال به عهده مشتری است.</p>
        </div>

        <div class="sp-cta">
            <h3>می‌خوای کالا رو برگردونی؟</h3>
            <p>با پشتیبانی تماس بگیر تا مراحل رو برات توضیح بدیم.</p>
            <a href="/contact.php" class="sp-cta-btn">تماس با پشتیبانی</a>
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