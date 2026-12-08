<?php
/**
 * faq.php — سوالات متداول
 */
require_once __DIR__ . '/config/init.php';

$pageTitle = 'سوالات متداول | آرایشی';
$pageDesc  = 'پاسخ سوالات پرتکرار درباره خرید، ارسال، پرداخت و بازگشت کالا';

/* ─────── FAQ از DB یا پیش‌فرض ─────── */
$faqs = [];

$defaultFaqs = [
    ['q' => 'چطور می‌توانم سفارش ثبت کنم؟',
     'a' => 'کافیه محصول مورد نظرتون رو به سبد خرید اضافه کنید، سپس وارد صفحه سبد خرید بشید و روی دکمه "ادامه و تسویه حساب" کلیک کنید. اطلاعات گیرنده رو وارد کنید و پرداخت رو تکمیل کنید.'],
    ['q' => 'هزینه ارسال چقدر است؟',
     'a' => 'هزینه ارسال بر اساس وزن و مقصد محاسبه می‌شود. برای سفارش‌های بالای ۵۰۰ هزار تومان، ارسال به سراسر کشور رایگان است.'],
    ['q' => 'چه مدت طول می‌کشد تا سفارش به دستم برسد؟',
     'a' => 'برای تهران معمولاً ۱ تا ۲ روز کاری و برای سایر شهرها ۲ تا ۴ روز کاری. زمان دقیق هنگام ثبت سفارش اطلاع‌رسانی می‌شود.'],
    ['q' => 'آیا محصولات اصل هستند؟',
     'a' => 'بله. تمامی محصولات ما با ضمانت اصالت و اورجینال بودن عرضه می‌شوند. در صورت مشاهده هرگونه مشکل، کالا قابل بازگشت است.'],
    ['q' => 'چطور سفارشم را پیگیری کنم؟',
     'a' => 'پس از ثبت سفارش، یک کد پیگیری دریافت می‌کنید. با مراجعه به صفحه "پیگیری سفارش" و وارد کردن کد، وضعیت سفارش را مشاهده کنید.'],
    ['q' => 'روش‌های پرداخت چیست؟',
     'a' => 'پرداخت آنلاین از طریق کلیه کارت‌های عضو شتاب. برای سفارش‌های خاص امکان پرداخت در محل نیز وجود دارد.'],
    ['q' => 'امکان بازگشت کالا وجود دارد؟',
     'a' => 'بله. تا ۷ روز پس از دریافت کالا، در صورت عدم استفاده و باز بودن پلمپ، امکان بازگشت وجود دارد. برای جزئیات بیشتر صفحه "رویه بازگشت" را مطالعه کنید.'],
    ['q' => 'اگر محصول با مشکل به دستم رسید چه کنم؟',
     'a' => 'در سریع‌ترین زمان با پشتیبانی تماس بگیرید. پس از تأیید مشکل، محصول جایگزین ارسال می‌شود یا مبلغ بازگردانده می‌شود.'],
];

try {
    $stmt = $pdo->query("SELECT * FROM faqs WHERE status = 1 ORDER BY sort_order ASC, id ASC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($rows)) {
        $faqs = $rows;
    } else {
        foreach ($defaultFaqs as $f) {
            $faqs[] = ['question' => $f['q'], 'answer' => $f['a']];
        }
    }
} catch (Exception $e) {
    foreach ($defaultFaqs as $f) {
        $faqs[] = ['question' => $f['q'], 'answer' => $f['a']];
    }
}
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
<link rel="canonical" href="https://moutab.ir/faq.php">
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
        <span class="sp-hero-tag">❓ کمک می‌خوای؟</span>
        <h1>سوالات متداول</h1>
        <p>پاسخ سوالات پرتکرار شما درباره خرید، ارسال، پرداخت و بازگشت کالا</p>
    </div>
</section>

<div class="sp-page">
    <div class="sp-inner-narrow">
        <nav class="sp-breadcrumb">
            <a href="/index.php">خانه</a>
            <span>/</span>
            <span class="current">سوالات متداول</span>
        </nav>

        <div class="sp-faq">
            <?php foreach ($faqs as $i => $f): ?>
                <div class="sp-faq-item" data-faq>
                    <button type="button" class="sp-faq-q" aria-expanded="false">
                        <span><?= e($f['question'] ?? $f['q'] ?? '') ?></span>
                        <span class="sp-faq-icon">+</span>
                    </button>
                    <div class="sp-faq-a">
                        <p><?= e($f['answer'] ?? $f['a'] ?? '') ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="sp-cta">
            <h3>سوال دیگه‌ای داری؟</h3>
            <p>اگه پاسخ سوالت رو پیدا نکردی، با ما تماس بگیر — کارشناسان ما آماده کمک هستن.</p>
            <a href="/contact.php" class="sp-cta-btn">تماس با پشتیبانی</a>
        </div>

    </div>
</div>

</main>

<?php include __DIR__ . '/components/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-faq]').forEach(function (item) {
        var btn = item.querySelector('.sp-faq-q');
        if (!btn) return;
        btn.addEventListener('click', function () {
            var isOpen = item.classList.contains('is-open');
            document.querySelectorAll('[data-faq]').forEach(function (other) {
                other.classList.remove('is-open');
                var b = other.querySelector('.sp-faq-q');
                b && b.setAttribute('aria-expanded', 'false');
            });
            if (!isOpen) {
                item.classList.add('is-open');
                btn.setAttribute('aria-expanded', 'true');
            }
        });
    });
});
</script>

<?php
$jsFiles = ['theme', 'menu'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/assets/js/' . $file . '.js';
    if (file_exists($p)) echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
}
?>
</body>
</html>