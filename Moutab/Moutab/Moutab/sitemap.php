<?php
/**
 * sitemap.php — نقشه سایت داینامیک
 * مسیر: public_html/sitemap.php
 *
 * نکته: بعد از ساخت این فایل، در .htaccess این خط رو اضافه کن:
 *   RewriteRule ^sitemap\.xml$ /sitemap.php [L]
 * تا sitemap.xml به این فایل ریدایرکت بشه.
 */

require_once __DIR__ . '/config/init.php';

header('Content-Type: application/xml; charset=utf-8');

$base = 'https://moutab.ir';

/* ─────── صفحات ثابت ─────── */
$staticPages = [
    ['loc' => '/',            'priority' => '1.0', 'changefreq' => 'daily'],
    ['loc' => '/products.php','priority' => '0.9', 'changefreq' => 'daily'],
    ['loc' => '/brands.php',  'priority' => '0.8', 'changefreq' => 'weekly'],
    ['loc' => '/blog.php',    'priority' => '0.8', 'changefreq' => 'daily'],
    ['loc' => '/about.php',   'priority' => '0.5', 'changefreq' => 'monthly'],
    ['loc' => '/contact.php', 'priority' => '0.5', 'changefreq' => 'monthly'],
    ['loc' => '/faq.php',     'priority' => '0.5', 'changefreq' => 'monthly'],
];

/* ─────── محصولات ─────── */
$products = [];
try {
    $stmt = $pdo->query("
        SELECT slug, image, updated_at, created_at
        FROM products
        WHERE status = 1
        ORDER BY updated_at DESC, id DESC
        LIMIT 5000
    ");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ─────── دسته‌ها ─────── */
$categories = [];
try {
    $stmt = $pdo->query("
        SELECT slug FROM categories
        WHERE status = 1
        ORDER BY sort_order ASC, id ASC
    ");
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
} catch (Exception $e) {}

/* ─────── برندها ─────── */
$brands = [];
try {
    $stmt = $pdo->query("
        SELECT name FROM brands
        WHERE status = 1
        ORDER BY sort_order ASC
    ");
    $brands = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
} catch (Exception $e) {}

/* ─────── پست‌های وبلاگ ─────── */
$posts = [];
try {
    $stmt = $pdo->query("
        SELECT slug, cover, updated_at, published_at
        FROM posts
        WHERE status = 1
        ORDER BY published_at DESC
        LIMIT 1000
    ");
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ─────── Helper: تبدیل تاریخ به ISO ─────── */
function to_iso($datetime) {
    if (!$datetime) return date('c');
    $ts = strtotime($datetime);
    return $ts ? date('c', $ts) : date('c');
}

/* ─────── Helper: تصویر با مسیر کامل ─────── */
function full_img($rel) {
    global $base;
    if (!$rel) return '';
    $path = __DIR__ . '/' . ltrim($rel, '/');
    if (!file_exists($path)) return '';
    return $base . '/' . ltrim($rel, '/');
}

/* ─────── شروع خروجی XML ─────── */
echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . PHP_EOL;
echo '        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . PHP_EOL;

/* ─────── ۱. صفحات ثابت ─────── */
foreach ($staticPages as $page) {
    echo '  <url>' . PHP_EOL;
    echo '    <loc>' . htmlspecialchars($base . $page['loc']) . '</loc>' . PHP_EOL;
    echo '    <lastmod>' . date('c') . '</lastmod>' . PHP_EOL;
    echo '    <changefreq>' . $page['changefreq'] . '</changefreq>' . PHP_EOL;
    echo '    <priority>' . $page['priority'] . '</priority>' . PHP_EOL;
    echo '  </url>' . PHP_EOL;
}

/* ─────── ۲. محصولات ─────── */
foreach ($products as $p) {
    $url = $base . '/product.php?slug=' . urlencode($p['slug']);
    $img = full_img($p['image'] ?? '');

    echo '  <url>' . PHP_EOL;
    echo '    <loc>' . htmlspecialchars($url) . '</loc>' . PHP_EOL;
    echo '    <lastmod>' . to_iso($p['updated_at'] ?? $p['created_at']) . '</lastmod>' . PHP_EOL;
    echo '    <changefreq>weekly</changefreq>' . PHP_EOL;
    echo '    <priority>0.8</priority>' . PHP_EOL;

    if ($img) {
        echo '    <image:image>' . PHP_EOL;
        echo '      <image:loc>' . htmlspecialchars($img) . '</image:loc>' . PHP_EOL;
        echo '      <image:title>' . htmlspecialchars($p['slug']) . '</image:title>' . PHP_EOL;
        echo '    </image:image>' . PHP_EOL;
    }

    echo '  </url>' . PHP_EOL;
}

/* ─────── ۳. دسته‌ها ─────── */
foreach ($categories as $slug) {
    $url = $base . '/products.php?cat=' . urlencode($slug);
    echo '  <url>' . PHP_EOL;
    echo '    <loc>' . htmlspecialchars($url) . '</loc>' . PHP_EOL;
    echo '    <lastmod>' . date('c') . '</lastmod>' . PHP_EOL;
    echo '    <changefreq>weekly</changefreq>' . PHP_EOL;
    echo '    <priority>0.7</priority>' . PHP_EOL;
    echo '  </url>' . PHP_EOL;
}

/* ─────── ۴. برندها ─────── */
foreach ($brands as $name) {
    $url = $base . '/products.php?brand=' . urlencode($name);
    echo '  <url>' . PHP_EOL;
    echo '    <loc>' . htmlspecialchars($url) . '</loc>' . PHP_EOL;
    echo '    <lastmod>' . date('c') . '</lastmod>' . PHP_EOL;
    echo '    <changefreq>monthly</changefreq>' . PHP_EOL;
    echo '    <priority>0.6</priority>' . PHP_EOL;
    echo '  </url>' . PHP_EOL;
}

/* ─────── ۵. پست‌های وبلاگ ─────── */
foreach ($posts as $post) {
    $url = $base . '/blog-post.php?slug=' . urlencode($post['slug']);
    $img = full_img($post['cover'] ?? '');

    echo '  <url>' . PHP_EOL;
    echo '    <loc>' . htmlspecialchars($url) . '</loc>' . PHP_EOL;
    echo '    <lastmod>' . to_iso($post['updated_at'] ?? $post['published_at']) . '</lastmod>' . PHP_EOL;
    echo '    <changefreq>monthly</changefreq>' . PHP_EOL;
    echo '    <priority>0.6</priority>' . PHP_EOL;

    if ($img) {
        echo '    <image:image>' . PHP_EOL;
        echo '      <image:loc>' . htmlspecialchars($img) . '</image:loc>' . PHP_EOL;
        echo '    </image:image>' . PHP_EOL;
    }

    echo '  </url>' . PHP_EOL;
}

echo '</urlset>' . PHP_EOL;