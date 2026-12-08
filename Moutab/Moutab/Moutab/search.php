<?php
/**
 * search.php — جستجوی محصولات
 */
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/helpers/products.php';

/* ─────── ورودی ─────── */
$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

if ($q === '') {
    header('Location: /products.php');
    exit;
}

$results = [];
$total = 0;
$pages = 1;

try {
    /* ─── جستجو در عنوان + توضیح کوتاه ─── */
    $whereSql = "
        p.status = 1 AND (
            p.title LIKE :q1
            OR p.short_description LIKE :q2
            OR p.description LIKE :q3
            OR EXISTS (
                SELECT 1 FROM categories c
                WHERE c.id = p.category_id AND c.title LIKE :q4
            )
        )
    ";
    $like = '%' . $q . '%';
    $params = [
        ':q1' => $like,
        ':q2' => $like,
        ':q3' => $like,
        ':q4' => $like,
    ];

    /* ─── شمارش ─── */
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
    $pages = max(1, (int)ceil($total / $perPage));
    $offset = ($page - 1) * $perPage;

    /* ─── لیست ─── */
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.slug, p.price, p.sale_price,
               p.image, p.badge, p.stock,
               c.title AS cat_title, c.slug AS cat_slug
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE $whereSql
        ORDER BY
            CASE
                WHEN p.title LIKE :q5 THEN 1
                WHEN p.title LIKE :q6 THEN 2
                ELSE 3
            END,
            p.is_featured DESC,
            p.created_at DESC
        LIMIT $perPage OFFSET $offset
    ");
    $params[':q5'] = $q . '%';       // شروع با عبارت
    $params[':q6'] = '%' . $q . '%'; // شامل عبارت
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

} catch (Exception $e) {
    $results = [];
}

/* ─────── SEO ─────── */
$pageTitle = 'جستجو: ' . $q . ' | آرایشی';
$pageDesc  = 'نتایج جستجو برای «' . $q . '» — ' . number_format($total) . ' محصول یافت شد.';

/* ─────── تصویر ─────── */
if (!function_exists('srch_img')) {
    function srch_img($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
    }
}

/* ─────── URL helper ─────── */
if (!function_exists('srch_url')) {
    function srch_url(array $override = []) {
        $params = array_merge($_GET, $override);
        $params = array_filter($params, function ($v) {
            return $v !== '' && $v !== null;
        });
        return '/search.php?' . http_build_query($params);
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
<meta name="robots" content="noindex, follow">
<link rel="canonical" href="https://moutab.ir/search.php?q=<?= urlencode($q) ?>">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">

<?php
$cssFiles = ['base', 'header', 'products-list', 'products', 'footer', 'swiper-theme', 'responsive'];
foreach ($cssFiles as $file) {
    $p = __DIR__ . '/assets/css/' . $file . '.css';
    if (file_exists($p)) {
        echo '<link rel="stylesheet" href="/assets/css/' . $file . '.css?v=' . filemtime($p) . '">' . PHP_EOL;
    }
}
?>
</head>
<body>

<a href="#main" class="skip-link">رفتن به محتوای اصلی</a>

<?php include __DIR__ . '/components/header.php'; ?>

<main id="main">

<!-- ═══════════ HEADER ═══════════ -->
<section class="pl-header">
    <div class="pl-inner">
        <nav class="breadcrumb" aria-label="مسیر">
            <a href="/index.php">خانه</a>
            <span>/</span>
            <a href="/products.php">محصولات</a>
            <span>/</span>
            <span class="current">جستجو</span>
        </nav>

        <div class="pl-head-info">
            <h1 class="pl-title">
                نتایج جستجو برای: <span style="color:var(--pl-brand)">«<?= e($q) ?>»</span>
            </h1>
            <div class="pl-count">
                <?php if ($total > 0): ?>
                    <?= number_format($total) ?> محصول یافت شد
                <?php else: ?>
                    محصولی یافت نشد
                <?php endif; ?>
            </div>
        </div>

        <!-- فرم جستجوی مجدد -->
        <form action="/search.php" method="get" style="margin-top:20px;max-width:600px">
            <div style="display:flex;gap:8px">
                <input type="search" name="q" value="<?= e($q) ?>"
                       placeholder="جستجوی محصول..."
                       style="flex:1;height:46px;padding:0 16px;border:1.5px solid var(--pl-border);border-radius:12px;background:#fff;font-family:inherit;font-size:.9rem;outline:none">
                <button type="submit"
                        style="padding:0 24px;height:46px;background:var(--pl-brand);color:#fff;border:0;border-radius:12px;font-family:inherit;font-size:.88rem;font-weight:700;cursor:pointer">
                    جستجو
                </button>
            </div>
        </form>
    </div>
</section>

<div class="pl-page">
    <div class="pl-inner">

        <?php if (empty($results)): ?>

            <!-- ═══════════ EMPTY ═══════════ -->
            <div class="pl-empty">
                <div class="pl-empty-icon">🔍</div>
                <h3>محصولی یافت نشد</h3>
                <p>متأسفانه محصولی با عبارت «<?= e($q) ?>» پیدا نکردیم.</p>
                <a href="/products.php" class="pl-empty-btn">مشاهده همه محصولات</a>
            </div>

        <?php else: ?>

            <!-- ═══════════ GRID ═══════════ -->
            <div class="pl-grid">
                <?php foreach ($results as $p):
                    $img = srch_img($p['image']);
                    $hasSale = !empty($p['sale_price']) && (int)$p['sale_price'] < (int)$p['price'];
                    $final = $hasSale ? (int)$p['sale_price'] : (int)$p['price'];
                    $old = $hasSale ? (int)$p['price'] : 0;
                    $disc = $hasSale && $old > 0 ? round(($old - $final) / $old * 100) : 0;
                    $inSt = (int)$p['stock'] > 0;
                    $link = '/product.php?slug=' . urlencode($p['slug']);
                ?>
                    <div class="pl-card">
                        <a href="<?= e($link) ?>" class="pl-card-link">
                            <div class="pl-card-image">
                                <?php if ($disc > 0): ?>
                                    <span class="pl-discount">٪<?= $disc ?></span>
                                <?php endif; ?>
                                <?php if (!empty($p['badge'])): ?>
                                    <span class="pl-badge"><?= e($p['badge']) ?></span>
                                <?php endif; ?>

                                <?php if ($img): ?>
                                    <img src="<?= e($img) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="pl-no-img">🛍️</span>
                                <?php endif; ?>

                                <?php if (!$inSt): ?>
                                    <span class="pl-out">ناموجود</span>
                                <?php endif; ?>
                            </div>
                        </a>

                        <div class="pl-card-body">
                            <?php if (!empty($p['cat_title'])): ?>
                                <a href="/products.php?cat=<?= urlencode($p['cat_slug']) ?>"
                                   class="pl-card-cat"><?= e($p['cat_title']) ?></a>
                            <?php endif; ?>

                            <a href="<?= e($link) ?>" class="pl-card-title-link">
                                <h3 class="pl-card-title"><?= e($p['title']) ?></h3>
                            </a>

                            <div class="pl-card-price">
                                <?php if ($old > 0): ?>
                                    <del><?= number_format($old) ?></del>
                                <?php endif; ?>
                                <strong><?= number_format($final) ?> <span>تومان</span></strong>
                            </div>

                            <?php if ($inSt): ?>
                                <button type="button" class="pl-add-btn"
                                        data-add-cart="<?= (int)$p['id'] ?>">
                                    <svg viewBox="0 0 24 24" width="16" height="16">
                                        <path d="M6 6h15l-1.5 9h-12z" fill="none" stroke="currentColor"
                                              stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        <circle cx="9" cy="20" r="1.5" fill="currentColor"/>
                                        <circle cx="18" cy="20" r="1.5" fill="currentColor"/>
                                    </svg>
                                    <span>افزودن به سبد</span>
                                </button>
                            <?php else: ?>
                                <button type="button" class="pl-add-btn disabled" disabled>
                                    <span>ناموجود</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- ═══════════ PAGINATION ═══════════ -->
            <?php if ($pages > 1): ?>
                <nav class="pl-pagination" aria-label="صفحه‌بندی">
                    <?php if ($page > 1): ?>
                        <a href="<?= e(srch_url(['page' => $page - 1])) ?>" class="pg-btn pg-prev">‹</a>
                    <?php endif; ?>

                    <?php
                        $start = max(1, $page - 2);
                        $end   = min($pages, $page + 2);
                        for ($i = $start; $i <= $end; $i++):
                            $isCur = $i === $page;
                    ?>
                        <a class="pg-num <?= $isCur ? 'active' : '' ?>"
                           href="<?= e(srch_url(['page' => $i])) ?>"><?= $i ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $pages): ?>
                        <a href="<?= e(srch_url(['page' => $page + 1])) ?>" class="pg-btn pg-next">›</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>

        <?php endif; ?>

    </div>
</div>

</main>

<?php include __DIR__ . '/components/footer.php'; ?>

<script src="/assets/vendor/swiper-bundle.min.js" defer></script>
<?php
$jsFiles = ['theme', 'menu', 'products-list'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/assets/js/' . $file . '.js';
    if (file_exists($p)) {
        echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
    }
}
?>
</body>
</html>