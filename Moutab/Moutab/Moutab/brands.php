<?php
/**
 * brands.php — صفحه اصلی برندها
 * مسیر: public_html/brands.php
 */
require_once __DIR__ . '/config/init.php';

/* ─────── همه برندها ─────── */
$brands = [];
try {
    $stmt = $pdo->query("
        SELECT b.id, b.name, b.logo, b.website,
               (SELECT COUNT(*) FROM products p
                WHERE p.status = 1
                  AND (p.brand_id = b.id OR p.title LIKE CONCAT('%', b.name, '%'))) AS products_count
        FROM brands b
        WHERE b.status = 1
        ORDER BY b.sort_order ASC, b.name ASC
    ");
    $brands = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    /* fallback بدون products_count */
    try {
        $stmt = $pdo->query("
            SELECT id, name, logo, website
            FROM brands WHERE status = 1
            ORDER BY sort_order ASC, name ASC
        ");
        $brands = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($brands as &$b) $b['products_count'] = 0;
        unset($b);
    } catch (Exception $e2) {}
}

/* ─────── گروه‌بندی الفبایی ─────── */
$grouped = [];
foreach ($brands as $b) {
    $initial = mb_strtoupper(mb_substr($b['name'], 0, 1, 'UTF-8'), 'UTF-8');
    if (!preg_match('/[A-Za-z]/', $initial)) {
        $initial = '#';
    }
    $grouped[$initial][] = $b;
}
ksort($grouped);

/* ─────── SEO ─────── */
$pageTitle = 'برندها | آرایشی';
$pageDesc  = 'همه برندهای محصولات آرایشی و بهداشتی موجود در فروشگاه آرایشی';

/* ─────── helper ─────── */
if (!function_exists('brands_img')) {
    function brands_img($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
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
<link rel="canonical" href="https://moutab.ir/brands.php">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">

<?php
$cssFiles = ['base', 'header', 'brands', 'footer', 'responsive'];
foreach ($cssFiles as $file) {
    $p = __DIR__ . '/assets/css/' . $file . '.css';
    if (file_exists($p)) {
        echo '<link rel="stylesheet" href="/assets/css/' . $file . '.css?v=' . filemtime($p) . '">' . PHP_EOL;
    }
}
?>
<style>
/* ───── استایل اختصاصی این صفحه ───── */
.br-page{background:var(--bg);padding:40px 0 60px;min-height:60vh}
.br-inner{width:min(1220px,94%);margin:0 auto;padding:0 15px}
.br-header{background:linear-gradient(135deg,#fff2f7 0%,#faf5f8 100%);padding:24px 0 40px;border-bottom:1px solid var(--line)}
[data-theme="dark"] .br-header{background:linear-gradient(135deg,#241820 0%,#1b1219 100%)}
.br-header .br-inner{padding:0 15px}
.br-breadcrumb{display:flex;align-items:center;gap:8px;font-size:.82rem;color:var(--muted);margin-bottom:20px;flex-wrap:wrap}
.br-breadcrumb a{color:var(--muted);text-decoration:none}
.br-breadcrumb a:hover{color:var(--brand)}
.br-breadcrumb .current{color:var(--text);font-weight:600}
.br-head-info{display:flex;align-items:baseline;justify-content:space-between;gap:16px;flex-wrap:wrap}
.br-title{margin:0;font-size:1.8rem;font-weight:900;color:var(--text);letter-spacing:-.5px}
.br-count{font-size:.88rem;color:var(--muted);font-weight:500}
.br-alpha{display:flex;flex-wrap:wrap;gap:6px;margin-top:22px}
.br-alpha a{padding:6px 12px;font-size:.82rem;font-weight:700;color:var(--muted);background:#fff;border:1px solid var(--line);border-radius:8px;text-decoration:none;transition:.2s}
[data-theme="dark"] .br-alpha a{background:#1e1b22}
.br-alpha a:hover{background:var(--brand);color:#fff;border-color:var(--brand)}
.br-group{margin-bottom:40px}
.br-group-letter{display:flex;align-items:center;gap:12px;margin-bottom:18px;padding-bottom:12px;border-bottom:2px solid var(--line)}
.br-group-letter span{font-size:1.4rem;font-weight:900;color:var(--brand);min-width:36px;height:36px;display:grid;place-items:center;background:var(--soft);border-radius:10px}
.br-group-letter small{color:var(--muted);font-size:.82rem}
.br-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px}
.br-card{display:flex;flex-direction:column;align-items:center;gap:10px;padding:20px 14px;background:var(--soft);border:1px solid var(--line);border-radius:14px;text-decoration:none;color:inherit;transition:.25s;position:relative;overflow:hidden}
.br-card::before{content:"";position:absolute;top:0;right:0;left:0;height:3px;background:var(--brand);transform:scaleX(0);transform-origin:right;transition:transform .3s}
.br-card:hover::before{transform:scaleX(1)}
.br-card:hover{transform:translateY(-4px);border-color:var(--brand);box-shadow:0 14px 28px -14px rgba(179,42,101,.28)}
.br-logo{width:72px;height:72px;display:grid;place-items:center;overflow:hidden;flex-shrink:0;transition:transform .3s}
.br-card:hover .br-logo{transform:scale(1.08)}
.br-logo img{max-width:100%;max-height:100%;object-fit:contain;filter:grayscale(.6);opacity:.8;transition:.3s}
.br-card:hover .br-logo img{filter:grayscale(0);opacity:1}
.br-logo-text{background:var(--line);border-radius:50%;color:var(--brand);font-size:1.8rem;font-weight:900;width:72px;height:72px;display:grid;place-items:center}
.br-card:hover .br-logo-text{background:var(--brand);color:#fff}
.br-name{font-size:.9rem;font-weight:700;color:var(--text);text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
.br-card:hover .br-name{color:var(--brand)}
.br-products{font-size:.72rem;color:var(--muted);background:var(--bg);padding:2px 10px;border-radius:999px;font-feature-settings:"ss02"}
[data-theme="dark"] .br-products{background:#191620}
.br-empty{text-align:center;padding:80px 20px;background:var(--soft);border:1px dashed var(--line);border-radius:20px}
.br-empty-icon{font-size:4rem;opacity:.3;margin-bottom:16px}
.br-empty h3{margin:0 0 8px;color:var(--text);font-weight:800}
.br-empty p{margin:0;color:var(--muted);font-size:.9rem}
@media(max-width:640px){
  .br-title{font-size:1.35rem}
  .br-page{padding:24px 0 40px}
  .br-grid{grid-template-columns:repeat(2,1fr);gap:10px}
  .br-card{padding:16px 10px}
  .br-logo,.br-logo-text{width:56px;height:56px;font-size:1.4rem}
  .br-name{font-size:.8rem}
  .br-group{margin-bottom:26px}
  .br-group-letter span{font-size:1.1rem;min-width:30px;height:30px}
}
</style>
</head>
<body>

<a href="#main" class="skip-link">رفتن به محتوای اصلی</a>

<?php include __DIR__ . '/components/header.php'; ?>

<main id="main">

<section class="br-header">
    <div class="br-inner">
        <nav class="br-breadcrumb">
            <a href="/index.php">خانه</a>
            <span>/</span>
            <span class="current">برندها</span>
        </nav>

        <div class="br-head-info">
            <h1 class="br-title">برندهای آرایشی</h1>
            <div class="br-count"><?= number_format(count($brands)) ?> برند</div>
        </div>

        <?php if (!empty($grouped)): ?>
            <div class="br-alpha">
                <?php foreach (array_keys($grouped) as $letter): ?>
                    <a href="#letter-<?= e($letter) ?>"><?= e($letter) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="br-page">
    <div class="br-inner">

        <?php if (empty($brands)): ?>
            <div class="br-empty">
                <div class="br-empty-icon">🏷️</div>
                <h3>هنوز برندی اضافه نشده</h3>
                <p>به‌زودی برندهای معتبر اضافه می‌شن.</p>
            </div>
        <?php else: ?>

            <?php foreach ($grouped as $letter => $list): ?>
                <section class="br-group" id="letter-<?= e($letter) ?>">
                    <div class="br-group-letter">
                        <span><?= e($letter) ?></span>
                        <small><?= number_format(count($list)) ?> برند</small>
                    </div>

                    <div class="br-grid">
                        <?php foreach ($list as $b):
                            $logo = brands_img($b['logo'] ?? '');
                            $link = '/products.php?brand=' . urlencode($b['name']);
                            $initial = mb_substr($b['name'], 0, 1, 'UTF-8');
                        ?>
                            <a href="<?= e($link) ?>" class="br-card" title="<?= e($b['name']) ?>">
                                <?php if ($logo): ?>
                                    <div class="br-logo">
                                        <img src="<?= e($logo) ?>" alt="<?= e($b['name']) ?>" loading="lazy">
                                    </div>
                                <?php else: ?>
                                    <div class="br-logo br-logo-text">
                                        <?= e($initial) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="br-name"><?= e($b['name']) ?></div>

                                <?php if (!empty($b['products_count'])): ?>
                                    <span class="br-products">
                                        <?= number_format((int)$b['products_count']) ?> محصول
                                    </span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>

        <?php endif; ?>

    </div>
</div>

</main>

<?php include __DIR__ . '/components/footer.php'; ?>

<?php
$jsFiles = ['theme', 'menu'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/assets/js/' . $file . '.js';
    if (file_exists($p)) {
        echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
    }
}
?>
</body>
</html>