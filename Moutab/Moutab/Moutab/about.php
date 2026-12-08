<?php
/**
 * about.php — درباره ما
 * مسیر: public_html/about.php
 */
require_once __DIR__ . '/config/init.php';

$pageTitle = 'درباره ما | آرایشی';
$pageDesc  = 'آرایشی — فروشگاه تخصصی محصولات آرایشی، بهداشتی و مراقبت پوست و مو با ضمانت اصالت کالا';
?>
<!doctype html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#b32a65">
<meta name="color-scheme" content="light dark">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<meta name="robots" content="index, follow">
<link rel="canonical" href="https://moutab.ir/about.php">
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
        <span class="sp-hero-tag">✨ داستان ما</span>
        <h1>درباره آرایشی</h1>
        <p>ما با عشق به زیبایی و کیفیت، محصولات اصل و اورجینال را به دست شما می‌رسانیم</p>
    </div>
</section>

<div class="sp-page">
    <div class="sp-inner-narrow">
        <nav class="sp-breadcrumb">
            <a href="/index.php">خانه</a>
            <span>/</span>
            <span class="current">درباره ما</span>
        </nav>

        <div class="sp-content">
            <h2>چرا آرایشی؟</h2>
            <p>
                فروشگاه آرایشی از سال ۱۳۹۸ فعالیت خود را در حوزه فروش آنلاین لوازم آرایشی و بهداشتی آغاز کرده است.
                هدف ما ارائه <strong>محصولات اورجینال</strong> با قیمت مناسب و خدمات مشتریان حرفه‌ای است.
            </p>
            <p>
                ما با تأمین‌کنندگان معتبر همکاری می‌کنیم و تمامی محصولات با <strong>ضمانت اصالت کالا</strong> عرضه می‌شوند.
                تیم پشتیبانی ما همواره آماده پاسخگویی به سوالات و راهنمایی شما در انتخاب محصول مناسب است.
            </p>
        </div>

        <div class="sp-features">
            <div class="sp-feature">
                <span class="sp-feature-icon">✓</span>
                <h3>ضمانت اصالت</h3>
                <p>تمام محصولات با ضمانت اصالت و اورجینال بودن عرضه می‌شوند</p>
            </div>
            <div class="sp-feature">
                <span class="sp-feature-icon">🚚</span>
                <h3>ارسال سریع</h3>
                <p>ارسال به سراسر کشور با بسته‌بندی ایمن و قابل پیگیری</p>
            </div>
            <div class="sp-feature">
                <span class="sp-feature-icon">💬</span>
                <h3>پشتیبانی ۲۴/۷</h3>
                <p>تیم پشتیبانی ما همیشه آماده کمک به شماست</p>
            </div>
            <div class="sp-feature">
                <span class="sp-feature-icon">↩</span>
                <h3>۷ روز بازگشت</h3>
                <p>امکان بازگشت کالا تا ۷ روز پس از دریافت</p>
            </div>
            <div class="sp-feature">
                <span class="sp-feature-icon">💳</span>
                <h3>پرداخت امن</h3>
                <p>درگاه پرداخت امن و مطمئن برای همه تراکنش‌ها</p>
            </div>
            <div class="sp-feature">
                <span class="sp-feature-icon">🎁</span>
                <h3>تخفیف‌های ویژه</h3>
                <p>پیشنهادات هفتگی و تخفیف‌های مناسبتی</p>
            </div>
        </div>

        <div class="sp-stats">
            <div class="sp-stat">
                <div class="sp-stat-value">+۵</div>
                <div class="sp-stat-label">سال تجربه</div>
            </div>
            <div class="sp-stat">
                <div class="sp-stat-value">+۵۰K</div>
                <div class="sp-stat-label">مشتری راضی</div>
            </div>
            <div class="sp-stat">
                <div class="sp-stat-value">+۱۰۰۰</div>
                <div class="sp-stat-label">محصول متنوع</div>
            </div>
            <div class="sp-stat">
                <div class="sp-stat-value">۲۴/۷</div>
                <div class="sp-stat-label">پشتیبانی</div>
            </div>
        </div>

        <div class="sp-content">
            <h2>مأموریت ما</h2>
            <p>
                ما می‌خواهیم تجربه‌ی خرید آنلاین لوازم آرایشی را برای همه‌ی ایرانیان آسان، مطمئن و لذت‌بخش کنیم.
                باور ما این است که زیبایی نباید سخت یا گران باشد.
            </p>
        </div>

        <div class="sp-cta">
            <h3>آماده‌ی خرید هستید؟</h3>
            <p>همین حالا از بین هزاران محصول متنوع انتخاب کنید و از خرید آنلاین لذت ببرید.</p>
            <a href="/products.php" class="sp-cta-btn">مشاهده محصولات</a>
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