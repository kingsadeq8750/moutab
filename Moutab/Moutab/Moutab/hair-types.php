<?php
/**
 * hair-types.php — صفحه انواع مو
 * مسیر: public_html/hair-types.php
 */
require_once __DIR__ . '/config/init.php';

/* ─────── دسته‌های مرتبط با مو ─────── */
$hairCategories = [];
try {
    $stmt = $pdo->query("
        SELECT c.id, c.title, c.slug,
               (SELECT COUNT(*) FROM products p
                WHERE p.category_id = c.id AND p.status = 1) AS products_count
        FROM categories c
        WHERE c.status = 1
          AND (
            c.slug LIKE '%hair%'
            OR c.slug LIKE '%keratin%'
            OR c.slug LIKE '%plex%'
            OR c.slug LIKE '%shampoo%'
            OR c.title LIKE '%مو%'
            OR c.title LIKE '%کراتین%'
            OR c.title LIKE '%شامپو%'
          )
        ORDER BY c.sort_order ASC, c.id ASC
    ");
    $hairCategories = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ─────── اگه دسته‌ای پیدا نشد، همه رو بگیر ─────── */
if (empty($hairCategories)) {
    try {
        $hairCategories = $pdo->query("
            SELECT c.id, c.title, c.slug,
                   (SELECT COUNT(*) FROM products p
                    WHERE p.category_id = c.id AND p.status = 1) AS products_count
            FROM categories c
            WHERE c.status = 1
            ORDER BY c.sort_order ASC, c.id ASC
            LIMIT 8
        ")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {}
}

/* ─────── محصولات پرفروش مو ─────── */
$hairProducts = [];
try {
    $stmt = $pdo->query("
        SELECT p.id, p.title, p.slug, p.price, p.sale_price, p.image, p.stock, p.badge
        FROM products p
        WHERE p.status = 1
          AND (
            p.title LIKE '%مو%'
            OR p.title LIKE '%کراتین%'
            OR p.title LIKE '%شامپو%'
            OR p.title LIKE '%ماسک مو%'
            OR p.title LIKE '%سرم مو%'
          )
        ORDER BY p.is_featured DESC, p.created_at DESC
        LIMIT 8
    ");
    $hairProducts = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ─────── SEO ─────── */
$pageTitle = 'انواع مو | آرایشی';
$pageDesc  = 'همه محصولات مراقبت از مو — کراتین، شامپو، ماسک، سرم و پلکس';

/* ─────── helper ─────── */
if (!function_exists('ht_img')) {
    function ht_img($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
    }
}

/* ─────── دسته‌های آماده برای نمایش ─────── */
$typeCards = [
    ['title' => 'موی خشک',        'desc' => 'آبرسانی و ترمیم',       'icon' => '💧', 'slug' => 'dry-hair'],
    ['title' => 'موی چرب',        'desc' => 'تعادل چربی',           'icon' => '⚖️', 'slug' => 'oily-hair'],
    ['title' => 'موی رنگ شده',    'desc' => 'حفظ رنگ و درخشندگی',   'icon' => '🎨', 'slug' => 'colored-hair'],
    ['title' => 'موی آسیب‌دیده',  'desc' => 'ترمیم و بازسازی',      'icon' => '🩹', 'slug' => 'damaged-hair'],
    ['title' => 'موی نازک',       'desc' => 'حجم و ضخامت',          'icon' => '✨', 'slug' => 'fine-hair'],
    ['title' => 'موی فر',         'desc' => 'کنترل و حالت‌دهی',     'icon' => '〰️', 'slug' => 'curly-hair'],
];

$treatmentCards = [
    ['title' => 'کراتین',   'icon' => '💎', 'slug' => 'keratin'],
    ['title' => 'پلکس',     'icon' => '🔗', 'slug' => 'plex'],
    ['title' => 'بوتاکس',   'icon' => '💫', 'slug' => 'hair-botox'],
    ['title' => 'ماسک مو',  'icon' => '🧴', 'slug' => 'hair-mask'],
    ['title' => 'سرم مو',   'icon' => '💧', 'slug' => 'hair-serum'],
    ['title' => 'شامپو',    'icon' => '🚿', 'slug' => 'shampoo'],
];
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
<link rel="canonical" href="https://moutab.ir/hair-types.php">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">

<?php
$cssFiles = ['base', 'header', 'products', 'footer', 'responsive'];
foreach ($cssFiles as $file) {
    $p = __DIR__ . '/assets/css/' . $file . '.css';
    if (file_exists($p)) {
        echo '<link rel="stylesheet" href="/assets/css/' . $file . '.css?v=' . filemtime($p) . '">' . PHP_EOL;
    }
}
?>
<style>
/* ───── hero ───── */
.ht-hero{background:linear-gradient(135deg,#2a1a24 0%,#1c1c21 100%);color:#fff;padding:60px 0 80px;position:relative;overflow:hidden}
.ht-hero::before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 20% 30%,rgba(179,42,101,.35) 0%,transparent 50%),radial-gradient(circle at 80% 70%,rgba(232,121,168,.2) 0%,transparent 50%);pointer-events:none}
.ht-hero-inner{width:min(1220px,94%);margin:0 auto;padding:0 15px;position:relative;text-align:center}
.ht-hero h1{margin:0 0 14px;font-size:2.2rem;font-weight:900;letter-spacing:-.5px}
.ht-hero p{margin:0 auto;max-width:560px;font-size:1rem;line-height:1.9;opacity:.85}
.ht-hero-tag{display:inline-block;margin-bottom:16px;padding:6px 16px;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);border-radius:999px;font-size:.82rem;font-weight:600}

/* ───── page ───── */
.ht-page{background:var(--bg);padding:50px 0 60px}
.ht-inner{width:min(1220px,94%);margin:0 auto;padding:0 15px}

/* section */
.ht-section{margin-bottom:60px}
.ht-section-title{display:flex;align-items:baseline;justify-content:space-between;gap:12px;margin-bottom:24px;padding-bottom:14px;border-bottom:2px solid var(--line)}
.ht-section-title h2{margin:0;font-size:1.4rem;font-weight:900;color:var(--text);display:flex;align-items:center;gap:8px}
.ht-section-title h2::before{content:"";width:6px;height:26px;background:var(--brand);border-radius:3px}
.ht-section-title a{font-size:.85rem;color:var(--brand);text-decoration:none;font-weight:700}

/* grid cards */
.ht-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:14px}
.ht-card{display:flex;flex-direction:column;gap:8px;padding:24px 18px;background:var(--soft);border:1px solid var(--line);border-radius:16px;text-decoration:none;color:inherit;text-align:center;transition:.28s cubic-bezier(.25,.1,.25,1)}
.ht-card:hover{transform:translateY(-4px);border-color:var(--brand);box-shadow:0 16px 30px -14px rgba(179,42,101,.28)}
.ht-card-icon{font-size:2.4rem;line-height:1;margin-bottom:6px;transition:transform .3s}
.ht-card:hover .ht-card-icon{transform:scale(1.15) rotate(-5deg)}
.ht-card-title{font-size:1rem;font-weight:800;color:var(--text);margin:0}
.ht-card-desc{font-size:.78rem;color:var(--muted);margin:0}

/* products mini */
.ht-products{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
.ht-product{background:var(--soft);border:1px solid var(--line);border-radius:16px;overflow:hidden;text-decoration:none;color:inherit;display:flex;flex-direction:column;transition:.25s}
.ht-product:hover{transform:translateY(-4px);border-color:var(--brand);box-shadow:0 16px 28px -14px rgba(179,42,101,.25)}
.ht-product-img{aspect-ratio:1/1;background:var(--bg);display:grid;place-items:center;padding:16px;position:relative;overflow:hidden}
.ht-product-img img{max-width:100%;max-height:100%;object-fit:contain;transition:transform .4s}
.ht-product:hover .ht-product-img img{transform:scale(1.06)}
.ht-product-img span{font-size:2.4rem;opacity:.3}
.ht-product-badge{position:absolute;top:10px;right:10px;background:#d7194b;color:#fff;font-size:.68rem;font-weight:800;padding:3px 9px;border-radius:999px;font-feature-settings:"ss02"}
.ht-product-body{padding:12px 14px 14px;display:flex;flex-direction:column;gap:6px;flex:1}
.ht-product-title{margin:0;font-size:.86rem;font-weight:700;color:var(--text);line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.6em}
.ht-product:hover .ht-product-title{color:var(--brand)}
.ht-product-price{display:flex;align-items:baseline;gap:6px;margin-top:auto;flex-wrap:wrap}
.ht-product-price del{font-size:.7rem;color:#b8aeba}
.ht-product-price strong{font-size:.95rem;font-weight:800;color:var(--brand);font-feature-settings:"ss02"}
.ht-product-price strong span{font-size:.66rem;color:var(--muted);font-weight:500}

/* CTA */
.ht-cta{margin-top:20px;padding:36px 28px;background:linear-gradient(135deg,#b32a65 0%,#7a1a44 100%);border-radius:20px;color:#fff;text-align:center;position:relative;overflow:hidden}
.ht-cta::before{content:"💇";position:absolute;top:-20px;left:20px;font-size:8rem;opacity:.08}
.ht-cta h3{margin:0 0 10px;font-size:1.3rem;font-weight:900;position:relative}
.ht-cta p{margin:0 0 22px;font-size:.9rem;opacity:.9;position:relative;max-width:520px;margin-inline:auto}
.ht-cta a{display:inline-block;padding:12px 28px;background:#fff;color:#b32a65;text-decoration:none;border-radius:12px;font-weight:800;font-size:.9rem;transition:.25s;position:relative}
.ht-cta a:hover{transform:translateY(-2px);box-shadow:0 12px 24px -8px rgba(0,0,0,.3)}

/* empty */
.ht-empty{text-align:center;padding:60px 20px;background:var(--soft);border:1px dashed var(--line);border-radius:20px}
.ht-empty-icon{font-size:3rem;opacity:.35;margin-bottom:12px}
.ht-empty p{margin:0 0 18px;color:var(--muted);font-size:.9rem}
.ht-empty a{display:inline-block;padding:10px 24px;background:var(--brand);color:#fff;text-decoration:none;border-radius:10px;font-weight:700;font-size:.86rem}

/* responsive */
@media(max-width:900px){
  .ht-hero{padding:44px 0 60px}
  .ht-hero h1{font-size:1.6rem}
  .ht-hero p{font-size:.9rem}
  .ht-products{grid-template-columns:repeat(3,1fr);gap:10px}
  .ht-grid{grid-template-columns:repeat(2,1fr);gap:10px}
  .ht-section{margin-bottom:44px}
  .ht-section-title h2{font-size:1.15rem}
}
@media(max-width:560px){
  .ht-page{padding:30px 0 44px}
  .ht-hero h1{font-size:1.35rem}
  .ht-hero p{font-size:.82rem}
  .ht-products{grid-template-columns:repeat(2,1fr)}
  .ht-card{padding:18px 12px}
  .ht-card-icon{font-size:2rem}
  .ht-card-title{font-size:.88rem}
  .ht-card-desc{font-size:.7rem}
  .ht-product-body{padding:10px 12px 12px}
  .ht-product-title{font-size:.78rem}
  .ht-product-price strong{font-size:.86rem}
  .ht-cta{padding:28px 20px}
  .ht-cta h3{font-size:1.05rem}
  .ht-cta p{font-size:.82rem}
}
</style>
</head>
<body>

<a href="#main" class="skip-link">رفتن به محتوای اصلی</a>

<?php include __DIR__ . '/components/header.php'; ?>

<main id="main">

<!-- ═══════ HERO ═══════ -->
<section class="ht-hero">
    <div class="ht-hero-inner">
        <span class="ht-hero-tag">✨ مراقبت تخصصی</span>
        <h1>انواع مو و مراقبت از آن</h1>
        <p>از تشخیص نوع مو تا انتخاب محصولات مناسب — همه‌چیز برای موهای سالم و درخشان</p>
    </div>
</section>

<div class="ht-page">
    <div class="ht-inner">

        <!-- ═══════ بر اساس نوع مو ═══════ -->
        <section class="ht-section">
            <div class="ht-section-title">
                <h2>بر اساس نوع مو</h2>
                <a href="/products.php">مشاهده همه ←</a>
            </div>

            <div class="ht-grid">
                <?php foreach ($typeCards as $t): ?>
                    <a href="/products.php?cat=<?= urlencode($t['slug']) ?>" class="ht-card">
                        <div class="ht-card-icon"><?= $t['icon'] ?></div>
                        <h3 class="ht-card-title"><?= e($t['title']) ?></h3>
                        <p class="ht-card-desc"><?= e($t['desc']) ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ═══════ بر اساس درمان ═══════ -->
        <section class="ht-section">
            <div class="ht-section-title">
                <h2>بر اساس نوع درمان</h2>
                <a href="/products.php">مشاهده همه ←</a>
            </div>

            <div class="ht-grid">
                <?php foreach ($treatmentCards as $t): ?>
                    <a href="/products.php?cat=<?= urlencode($t['slug']) ?>" class="ht-card">
                        <div class="ht-card-icon"><?= $t['icon'] ?></div>
                        <h3 class="ht-card-title"><?= e($t['title']) ?></h3>
                        <p class="ht-card-desc">محصولات مرتبط</p>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ═══════ دسته‌های واقعی از DB ═══════ -->
        <?php if (!empty($hairCategories)): ?>
        <section class="ht-section">
            <div class="ht-section-title">
                <h2>دسته‌بندی‌های مراقبت مو</h2>
            </div>

            <div class="ht-grid">
                <?php foreach ($hairCategories as $c): ?>
                    <a href="/products.php?cat=<?= urlencode($c['slug']) ?>" class="ht-card">
                        <div class="ht-card-icon">🧴</div>
                        <h3 class="ht-card-title"><?= e($c['title']) ?></h3>
                        <p class="ht-card-desc">
                            <?= number_format((int)($c['products_count'] ?? 0)) ?> محصول
                        </p>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- ═══════ محصولات پرفروش مو ═══════ -->
        <?php if (!empty($hairProducts)): ?>
        <section class="ht-section">
            <div class="ht-section-title">
                <h2>محصولات پرفروش مو</h2>
                <a href="/products.php">مشاهده همه ←</a>
            </div>

            <div class="ht-products">
                <?php foreach ($hairProducts as $p):
                    $img = ht_img($p['image'] ?? '');
                    $hasSale = !empty($p['sale_price']) && (int)$p['sale_price'] < (int)$p['price'];
                    $final = $hasSale ? (int)$p['sale_price'] : (int)$p['price'];
                    $old = $hasSale ? (int)$p['price'] : 0;
                    $disc = $hasSale && $old > 0 ? round(($old - $final) / $old * 100) : 0;
                    $link = '/product.php?slug=' . urlencode($p['slug']);
                ?>
                    <a href="<?= e($link) ?>" class="ht-product">
                        <div class="ht-product-img">
                            <?php if ($disc > 0): ?>
                                <span class="ht-product-badge">٪<?= $disc ?></span>
                            <?php endif; ?>
                            <?php if ($img): ?>
                                <img src="<?= e($img) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <span>🧴</span>
                            <?php endif; ?>
                        </div>
                        <div class="ht-product-body">
                            <h3 class="ht-product-title"><?= e($p['title']) ?></h3>
                            <div class="ht-product-price">
                                <?php if ($old > 0): ?><del><?= number_format($old) ?></del><?php endif; ?>
                                <strong><?= number_format($final) ?> <span>تومان</span></strong>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- ═══════ CTA ═══════ -->
        <div class="ht-cta">
            <h3>مشاوره تخصصی مراقبت از مو</h3>
            <p>نمی‌دونی چه محصولی برای موهات مناسبه؟ با کارشناسان ما تماس بگیر یا همه محصولات رو ببین.</p>
            <a href="/products.php">مشاهده همه محصولات</a>
        </div>

    </div>
</div>

</main>

<?php include __DIR__ . '/components/footer.php'; ?>

<?php
$jsFiles = ['theme', 'menu', 'products'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/assets/js/' . $file . '.js';
    if (file_exists($p)) {
        echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
    }
}
?>
</body>
</html>