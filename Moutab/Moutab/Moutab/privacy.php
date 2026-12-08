<?php
require_once __DIR__ . '/config/init.php';
$pageTitle = 'حریم خصوصی | آرایشی';
$pageDesc  = 'سیاست حفظ حریم خصوصی و اطلاعات کاربران در فروشگاه آرایشی';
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
<link rel="canonical" href="https://moutab.ir/privacy.php">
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
        <span class="sp-hero-tag">🔒 اعتماد شما</span>
        <h1>حریم خصوصی</h1>
        <p>تعهد ما به حفظ اطلاعات شخصی شما</p>
    </div>
</section>

<div class="sp-page">
    <div class="sp-inner-narrow">
        <nav class="sp-breadcrumb">
            <a href="/index.php">خانه</a><span>/</span>
            <span class="current">حریم خصوصی</span>
        </nav>

        <div class="sp-content">
            <h2>۱. اطلاعاتی که جمع‌آوری می‌کنیم</h2>
            <p>ما اطلاعات زیر را برای ارائه خدمات بهتر جمع‌آوری می‌کنیم:</p>
            <ul>
                <li>نام و نام خانوادگی</li>
                <li>شماره موبایل و ایمیل</li>
                <li>آدرس پستی برای ارسال سفارش</li>
                <li>اطلاعات سفارش‌ها و تراکنش‌ها</li>
            </ul>

            <h2>۲. نحوه استفاده از اطلاعات</h2>
            <p>اطلاعات شما فقط برای این موارد استفاده می‌شود:</p>
            <ul>
                <li>پردازش و ارسال سفارش‌ها</li>
                <li>ارتباط درباره سفارش‌ها</li>
                <li>بهبود تجربه کاربری</li>
                <li>ارسال پیشنهادات ویژه (در صورت رضایت شما)</li>
            </ul>

            <h2>۳. حفظ امنیت اطلاعات</h2>
            <p>ما از پروتکل‌های امنیتی HTTPS، رمزنگاری داده‌ها و سیستم‌های احراز هویت قوی استفاده می‌کنیم. تمامی رمزهای عبور به‌صورت hash شده ذخیره می‌شوند.</p>

            <h2>۴. اشتراک با اشخاص ثالث</h2>
            <p>ما اطلاعات شما را با هیچ شخص ثالثی به اشتراک نمی‌گذاریم، مگر در موارد زیر:</p>
            <ul>
                <li>شرکت‌های پستی برای ارسال سفارش</li>
                <li>درگاه پرداخت برای تکمیل تراکنش</li>
                <li>در صورت درخواست قانونی از مراجع قضایی</li>
            </ul>

            <h2>۵. کوکی‌ها (Cookies)</h2>
            <p>ما از کوکی‌ها برای نگه‌داشتن سبد خرید، ورود به حساب و بهبود تجربه کاربری استفاده می‌کنیم. می‌توانید کوکی‌ها را از مرورگر خود غیرفعال کنید.</p>

            <h2>۶. حقوق شما</h2>
            <p>شما حق دسترسی، ویرایش یا حذف اطلاعات شخصی خود را دارید. برای این کار از طریق حساب کاربری یا پشتیبانی اقدام کنید.</p>

            <h2>۷. تماس با ما</h2>
            <p>در صورت هرگونه سوال درباره حریم خصوصی، با ایمیل <a href="mailto:info@moutab.ir">info@moutab.ir</a> تماس بگیرید.</p>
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