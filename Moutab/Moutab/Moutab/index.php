<?php
/**
 * index.php — صفحه اصلی فروشگاه
 */
require_once __DIR__ . '/config/init.php';

// SEO
$pageTitle = 'آرایشی | فروشگاه لوازم آرایشی و بهداشتی';
$pageDesc  = 'خرید آنلاین لوازم آرایشی، مراقبت پوست و مو و بهداشت شخصی با ضمانت اصالت کالا و ارسال سریع.';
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
<meta name="robots" content="index, follow, max-image-preview:large">

<link rel="canonical" href="https://moutab.ir/">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">
<link rel="apple-touch-icon" href="/assets/svg/favicon.svg">

<!-- Open Graph -->
<meta property="og:type" content="website">
<meta property="og:locale" content="fa_IR">
<meta property="og:site_name" content="آرایشی">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDesc) ?>">
<meta property="og:url" content="https://moutab.ir/">
<meta property="og:image" content="https://moutab.ir/assets/svg/og-cover.svg">

<!-- Twitter -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($pageTitle) ?>">
<meta name="twitter:description" content="<?= e($pageDesc) ?>">
<meta name="twitter:image" content="https://moutab.ir/assets/svg/og-cover.svg">

<?php
// Vendor CSS
echo '<link rel="stylesheet" href="/assets/vendor/swiper-bundle.min.css">' . PHP_EOL;

// Custom CSS — ترتیب مهم
$cssFiles = [
    'base',
    'header',
    'hero',        // ← جدید
    'categories',
    'products',
 'offer',
    'benefits',
    'brands',
    'reviews',
'blog',
    'footer',
    'swiper-theme',
    'responsive',
];
foreach ($cssFiles as $file) {
    $path = __DIR__ . '/assets/css/' . $file . '.css';
    if (file_exists($path)) {
        $ver = filemtime($path);
        echo '<link rel="stylesheet" href="/assets/css/' . $file . '.css?v=' . $ver . '">' . PHP_EOL;
    }
}
?>

<!-- Structured Data -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "WebSite",
  "url": "https://moutab.ir/",
  "name": "آرایشی",
  "inLanguage": "fa-IR",
  "potentialAction": {
    "@type": "SearchAction",
    "target": "https://moutab.ir/search.php?q={search_term_string}",
    "query-input": "required name=search_term_string"
  }
}
</script>
</head>
<body>

<a href="#main" class="skip-link">رفتن به محتوای اصلی</a>

<?php include __DIR__ . '/components/header.php'; ?>

<main id="main">

<?php
// سکشن‌ها — هر کدام اگر فایلش نبود، رد می‌شود
$sections = [
    'hero',         // اسلایدر اصلی
    'categories',   // دسته‌بندی ویژه
    'products',     // پرفروش‌ها
    'offer',        // بنر تخفیف — اگر نداری، رد شو
    'benefits',     // مزایا
    'brands',       // برندها
    'reviews',      // نظرات
'blog',
];

foreach ($sections as $section) {
    $file = __DIR__ . '/components/' . $section . '.php';
    if (file_exists($file)) {
        include $file;
    }
}
?>

</main>

<?php include __DIR__ . '/components/footer.php'; ?>

<!-- Vendor JS -->
<script src="/assets/vendor/swiper-bundle.min.js" defer></script>

<?php
// Custom JS — ترتیب مهم
$jsFiles = [
  'theme',
  'menu',
    'hero',
    'categories',
    'products',
    'brands',
    'reviews',
'blog',
];
foreach ($jsFiles as $file) {
    $path = __DIR__ . '/assets/js/' . $file . '.js';
    if (file_exists($path)) {
        $ver = filemtime($path);
        echo '<script src="/assets/js/' . $file . '.js?v=' . $ver . '" defer></script>' . PHP_EOL;
    }
}
?>
</body>
</html>