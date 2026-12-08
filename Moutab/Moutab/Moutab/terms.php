<?php
require_once __DIR__ . '/config/init.php';
$pageTitle = 'قوانین و مقررات | آرایشی';
$pageDesc  = 'شرایط و قوانین خرید از فروشگاه آرایشی';
?>
<!doctype html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#b32a65">
<meta name="csrf-token" content="<?= csrf_token() ?>">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<meta name="robots" content="index, follow">
<link rel="canonical" href="https://moutab.ir/terms.php">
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
        <span class="sp-hero-tag">📜 شرایط استفاده</span>
        <h1>قوانین و مقررات</h1>
        <p>لطفاً پیش از خرید، شرایط استفاده از خدمات را مطالعه کنید</p>
    </div>
</section>

<div class="sp-page">
    <div class="sp-inner-narrow">
        <nav class="sp-breadcrumb">
            <a href="/index.php">خانه</a><span>/</span>
            <span class="current">قوانین و مقررات</span>
        </nav>

        <div class="sp-content">
            <h2>۱. پذیرش قوانین</h2>
            <p>با ثبت سفارش در فروشگاه آرایشی، شما تمامی قوانین و مقررات این فروشگاه را پذیرفته‌اید. در صورت عدم پذیرش، لطفاً از خرید خودداری کنید.</p>

            <h2>۲. ثبت سفارش</h2>
            <p>تمامی سفارش‌ها پس از تکمیل پرداخت، وارد مرحله پردازش می‌شوند. تأیید نهایی سفارش پس از تماس تلفنی (در صورت نیاز) انجام می‌شود.</p>

            <h2>۳. قیمت‌ها و پرداخت</h2>
            <p>قیمت‌های درج‌شده در سایت به تومان و شامل مالیات بر ارزش افزوده است. فروشگاه حق تغییر قیمت‌ها را در هر زمان محفوظ می‌داند.</p>

            <h2>۴. ارسال سفارش</h2>
            <p>ارسال به سراسر کشور از طریق پست و پیک انجام می‌شود. زمان تحویل بسته به مقصد متغیر است (۱ تا ۴ روز کاری).</p>

            <h2>۵. اصالت کالا</h2>
            <p>تمامی محصولات اورجینال و دارای ضمانت اصالت هستند. در صورت مشاهده هرگونه تخلف، موضوع را با پشتیبانی در میان بگذارید.</p>

            <h2>۶. بازگشت کالا</h2>
            <p>طبق شرایط بازگشت کالا (صفحه «رویه بازگشت») تا ۷ روز پس از دریافت، امکان بازگشت محصول وجود دارد.</p>

            <h2>۷. حفظ اطلاعات کاربری</h2>
            <p>کاربران موظف به حفظ اطلاعات حساب کاربری خود هستند. در صورت افشای رمز عبور، فروشگاه مسئولیتی ندارد.</p>

            <h2>۸. تغییر قوانین</h2>
            <p>فروشگاه حق تغییر قوانین را در هر زمان محفوظ می‌داند. تغییرات از زمان انتشار در سایت لازم‌الاجرا خواهند بود.</p>

            <h2>۹. حل اختلاف</h2>
            <p>در صورت بروز هرگونه اختلاف، موضوع از طریق مذاکره دوستانه حل خواهد شد. در غیر این صورت مراجع قانونی صالح اقدام خواهند کرد.</p>
        </div>

        <div class="sp-cta">
            <h3>سوالی داری؟</h3>
            <p>اگه درباره قوانین سوالی داری، با پشتیبانی تماس بگیر.</p>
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