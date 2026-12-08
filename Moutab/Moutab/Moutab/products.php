<?php
/**
 * products.php — لیست محصولات با فیلتر و سورت
 * مسیر: public_html/products.php
 */
$__init = __DIR__ . '/config/init.php';
if (file_exists($__init)) {
    require_once $__init;
} else {
    die('فایل config/init.php پیدا نشد. مسیر: ' . $__init);
}
require_once __DIR__ . '/helpers/products.php';

/* ─────── ورودی‌ها ─────── */
$catSlug  = trim($_GET['cat']  ?? '');
$sort     = trim($_GET['sort'] ?? 'newest');
$search   = trim($_GET['q']    ?? '');
$minPrice = isset($_GET['min']) ? (int)$_GET['min'] : 0;
$maxPrice = isset($_GET['max']) ? (int)$_GET['max'] : 0;
$inStock  = !empty($_GET['stock']);
$onSale   = !empty($_GET['sale']);
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 12;

/* ─────── دسته فعلی ─────── */
$currentCategory = null;
if ($catSlug !== '') {
    $stmt = $pdo->prepare("SELECT id, title, slug FROM categories WHERE slug = :s AND status = 1 LIMIT 1");
    $stmt->execute([':s' => $catSlug]);
    $currentCategory = $stmt->fetch() ?: null;
}

/* ─────── فیلتر ─────── */
$filters = [
    'cat_id'    => $currentCategory ? (int)$currentCategory['id'] : 0,
    'min_price' => $minPrice,
    'max_price' => $maxPrice,
    'search'    => $search,
    'in_stock'  => $inStock,
    'on_sale'   => $onSale,
    'sort'      => $sort,
    'limit'     => $perPage,
    'offset'    => ($page - 1) * $perPage,
];

$products  = get_products_filtered($pdo, $filters);
$total     = count_products_filtered($pdo, $filters);
$pages     = max(1, (int)ceil($total / $perPage));
$cats      = get_all_categories($pdo);

/* ─────── SEO ─────── */
$pageTitle = $currentCategory
    ? $currentCategory['title'] . ' — خرید آنلاین | آرایشی'
    : 'همه محصولات | آرایشی';

$pageDesc = $currentCategory
    ? 'خرید ' . $currentCategory['title'] . ' با ضمانت اصالت و ارسال سریع'
    : 'خرید آنلاین محصولات آرایشی و بهداشتی';

/* ─────── توابع کمکی ─────── */
if (!function_exists('pl_img')) {
    function pl_img($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
    }
}

if (!function_exists('pl_url')) {
    function pl_url(array $override = []) {
        $params = array_merge($_GET, $override);
        $params = array_filter($params, function ($v) {
            return $v !== '' && $v !== null && $v !== 0 && $v !== '0' && $v !== false;
        });
        return '/products.php' . ($params ? '?' . http_build_query($params) : '');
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
<meta name="csrf-token" content="<?= function_exists('csrf_token') ? csrf_token() : '' ?>">

<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
<meta name="description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
<meta name="robots" content="index, follow">
<link rel="canonical" href="https://moutab.ir<?= htmlspecialchars(pl_url(['page' => null]), ENT_QUOTES, 'UTF-8') ?>">

<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">

<?php
echo '<link rel="stylesheet" href="/assets/vendor/swiper-bundle.min.css">' . PHP_EOL;

$cssFiles = [
    'base', 'header', 'categories', 'products',
    'products-list', 'footer', 'swiper-theme', 'responsive'
];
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

<!-- ═══════════ PAGE HEADER ═══════════ -->
<section class="pl-header">
    <div class="pl-inner">
        <nav class="breadcrumb" aria-label="مسیر">
            <a href="/index.php">خانه</a>
            <span>/</span>
            <a href="/products.php">محصولات</a>
            <?php if ($currentCategory): ?>
                <span>/</span>
                <span class="current"><?= htmlspecialchars($currentCategory['title'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </nav>

        <div class="pl-head-info">
            <h1 class="pl-title">
                <?= $currentCategory ? htmlspecialchars($currentCategory['title'], ENT_QUOTES, 'UTF-8') : 'همه محصولات' ?>
            </h1>
            <div class="pl-count"><?= number_format($total) ?> محصول موجود</div>
        </div>
    </div>
</section>

<div class="pl-page">
    <div class="pl-inner">
        <div class="pl-layout">

            <!-- ═══════════ SIDEBAR ═══════════ -->
            <aside class="pl-sidebar" id="plSidebar">

                <div class="sidebar-head">
                    <span class="sidebar-head-title">فیلترها</span>
                    <button type="button" class="sidebar-close" id="sidebarClose" aria-label="بستن">✕</button>
                </div>

                <?php if (!empty($cats)): ?>
                <div class="filter-box">
                    <h3 class="filter-title">دسته‌بندی</h3>
                    <ul class="filter-cats">
                        <li>
                            <a href="/products.php" class="<?= !$currentCategory ? 'active' : '' ?>">
                                <span>همه محصولات</span>
                            </a>
                        </li>
                        <?php foreach ($cats as $c): ?>
                            <li>
                                <a href="<?= htmlspecialchars(pl_url(['cat' => $c['slug'], 'page' => null]), ENT_QUOTES, 'UTF-8') ?>"
                                   class="<?= $currentCategory && $currentCategory['id'] == $c['id'] ? 'active' : '' ?>">
                                    <span><?= htmlspecialchars($c['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="count"><?= number_format((int)($c['products_count'] ?? 0)) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <form method="get" action="/products.php" class="filters-form" id="filtersForm">
                    <?php if ($currentCategory): ?>
                        <input type="hidden" name="cat" value="<?= htmlspecialchars($currentCategory['slug'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <?php if ($search !== ''): ?>
                        <input type="hidden" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="filter-box">
                        <h3 class="filter-title">محدوده قیمت (تومان)</h3>
                        <div class="price-inputs">
                            <input type="number" name="min" placeholder="از" min="0"
                                   value="<?= $minPrice > 0 ? (int)$minPrice : '' ?>"
                                   inputmode="numeric">
                            <span class="price-sep">—</span>
                            <input type="number" name="max" placeholder="تا" min="0"
                                   value="<?= $maxPrice > 0 ? (int)$maxPrice : '' ?>"
                                   inputmode="numeric">
                        </div>
                    </div>

                    <div class="filter-box">
                        <h3 class="filter-title">ویژگی‌ها</h3>
                        <label class="check-row">
                            <input type="checkbox" name="stock" value="1" <?= $inStock ? 'checked' : '' ?>>
                            <span>فقط کالاهای موجود</span>
                        </label>
                        <label class="check-row">
                            <input type="checkbox" name="sale" value="1" <?= $onSale ? 'checked' : '' ?>>
                            <span>فقط تخفیف‌دارها</span>
                        </label>
                    </div>

                    <button type="submit" class="filter-submit">اعمال فیلتر</button>

                    <?php if ($minPrice || $maxPrice || $inStock || $onSale): ?>
                        <a href="<?= htmlspecialchars(pl_url(['min' => null, 'max' => null, 'stock' => null, 'sale' => null, 'page' => null]), ENT_QUOTES, 'UTF-8') ?>"
                           class="filter-clear">حذف فیلترها</a>
                    <?php endif; ?>
                </form>
            </aside>

            <!-- ═══════════ MAIN ═══════════ -->
            <section class="pl-main">

                <!-- Sort bar -->
                <div class="pl-sortbar">
                    <button type="button" class="filter-toggle" id="filterToggle">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                            <path d="M4 6h16M7 12h10M10 18h4" fill="none" stroke="currentColor"
                                  stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        <span>فیلتر</span>
                    </button>

                    <div class="sort-chips">
                        <a href="<?= htmlspecialchars(pl_url(['sort' => 'newest', 'page' => null]), ENT_QUOTES, 'UTF-8') ?>"
                           class="sort-chip <?= $sort === 'newest' ? 'active' : '' ?>">جدیدترین</a>
                        <a href="<?= htmlspecialchars(pl_url(['sort' => 'popular', 'page' => null]), ENT_QUOTES, 'UTF-8') ?>"
                           class="sort-chip <?= $sort === 'popular' ? 'active' : '' ?>">محبوب‌ترین</a>
                        <a href="<?= htmlspecialchars(pl_url(['sort' => 'cheapest', 'page' => null]), ENT_QUOTES, 'UTF-8') ?>"
                           class="sort-chip <?= $sort === 'cheapest' ? 'active' : '' ?>">ارزان‌ترین</a>
                        <a href="<?= htmlspecialchars(pl_url(['sort' => 'expensive', 'page' => null]), ENT_QUOTES, 'UTF-8') ?>"
                           class="sort-chip <?= $sort === 'expensive' ? 'active' : '' ?>">گران‌ترین</a>
                    </div>

                    <div class="view-toggle">
                        <button type="button" class="view-btn active" data-view="grid" aria-label="شبکه">
                            <svg viewBox="0 0 24 24" width="16" height="16">
                                <rect x="3" y="3" width="7" height="7" fill="none" stroke="currentColor" stroke-width="2"/>
                                <rect x="14" y="3" width="7" height="7" fill="none" stroke="currentColor" stroke-width="2"/>
                                <rect x="3" y="14" width="7" height="7" fill="none" stroke="currentColor" stroke-width="2"/>
                                <rect x="14" y="14" width="7" height="7" fill="none" stroke="currentColor" stroke-width="2"/>
                            </svg>
                        </button>
                        <button type="button" class="view-btn" data-view="list" aria-label="لیست">
                            <svg viewBox="0 0 24 24" width="16" height="16">
                                <path d="M4 6h16M4 12h16M4 18h16" fill="none" stroke="currentColor"
                                      stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Grid -->
                <?php if (empty($products)): ?>
                    <div class="pl-empty">
                        <div class="pl-empty-icon">🔍</div>
                        <h3>محصولی یافت نشد</h3>
                        <p>فیلترها را تغییر دهید یا همه محصولات را ببینید.</p>
                        <a href="/products.php" class="pl-empty-btn">مشاهده همه محصولات</a>
                    </div>
                <?php else: ?>
                    <div class="pl-grid" id="plGrid">
                        <?php foreach ($products as $p):
                            $img = pl_img($p['image'] ?? '');
                            $hasSale = !empty($p['sale_price']) && (int)$p['sale_price'] < (int)$p['price'];
                            $final = $hasSale ? (int)$p['sale_price'] : (int)$p['price'];
                            $old = $hasSale ? (int)$p['price'] : 0;
                            $disc = $hasSale && $old > 0 ? round(($old - $final) / $old * 100) : 0;
                            $inSt = (int)($p['stock'] ?? 0) > 0;
                            $link = '/product.php?slug=' . urlencode($p['slug']);
                        ?>
                            <div class="pl-card">
                                <a href="<?= htmlspecialchars($link, ENT_QUOTES, 'UTF-8') ?>" class="pl-card-link">
                                    <div class="pl-card-image">
                                        <?php if ($disc > 0): ?>
                                            <span class="pl-discount">٪<?= $disc ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($p['badge'])): ?>
                                            <span class="pl-badge"><?= htmlspecialchars($p['badge'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>

                                        <?php if ($img): ?>
                                            <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"
                                                 alt="<?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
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
                                        <a href="<?= htmlspecialchars(pl_url(['cat' => $p['cat_slug'], 'page' => null]), ENT_QUOTES, 'UTF-8') ?>"
                                           class="pl-card-cat"><?= htmlspecialchars($p['cat_title'], ENT_QUOTES, 'UTF-8') ?></a>
                                    <?php endif; ?>

                                    <a href="<?= htmlspecialchars($link, ENT_QUOTES, 'UTF-8') ?>" class="pl-card-title-link">
                                        <h3 class="pl-card-title"><?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                    </a>

                                    <div class="pl-card-price">
                                        <?php if ($old > 0): ?>
                                            <del><?= number_format($old) ?></del>
                                        <?php endif; ?>
                                        <strong><?= number_format($final) ?> <span>تومان</span></strong>
                                    </div>

                                    <?php if ($inSt): ?>
                                        <button type="button" class="pl-add-btn" data-add-cart="<?= (int)$p['id'] ?>">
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

                    <!-- Pagination -->
                    <?php if ($pages > 1): ?>
                        <nav class="pl-pagination" aria-label="صفحه‌بندی">
                            <?php if ($page > 1): ?>
                                <a href="<?= htmlspecialchars(pl_url(['page' => $page - 1]), ENT_QUOTES, 'UTF-8') ?>" class="pg-btn">‹</a>
                            <?php else: ?>
                                <span class="pg-btn disabled">‹</span>
                            <?php endif; ?>

                            <?php
                                $start = max(1, $page - 2);
                                $end   = min($pages, $page + 2);
                                if ($start > 1) {
                                    echo '<a class="pg-num" href="' . htmlspecialchars(pl_url(['page' => 1]), ENT_QUOTES, 'UTF-8') . '">1</a>';
                                    if ($start > 2) echo '<span class="pg-dots">…</span>';
                                }
                                for ($i = $start; $i <= $end; $i++) {
                                    $cur = $i === $page ? ' active' : '';
                                    echo '<a class="pg-num' . $cur . '" href="' . htmlspecialchars(pl_url(['page' => $i]), ENT_QUOTES, 'UTF-8') . '">' . $i . '</a>';
                                }
                                if ($end < $pages) {
                                    if ($end < $pages - 1) echo '<span class="pg-dots">…</span>';
                                    echo '<a class="pg-num" href="' . htmlspecialchars(pl_url(['page' => $pages]), ENT_QUOTES, 'UTF-8') . '">' . $pages . '</a>';
                                }
                            ?>

                            <?php if ($page < $pages): ?>
                                <a href="<?= htmlspecialchars(pl_url(['page' => $page + 1]), ENT_QUOTES, 'UTF-8') ?>" class="pg-btn">›</a>
                            <?php else: ?>
                                <span class="pg-btn disabled">›</span>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>

            </section>
        </div>
    </div>
</div>

</main>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<?php include __DIR__ . '/components/footer.php'; ?>

<script src="/assets/vendor/swiper-bundle.min.js" defer></script>
<?php
$jsFiles = ['menu', 'products-list'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/assets/js/' . $file . '.js';
    if (file_exists($p)) {
        echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
    }
}
?>
</body>
</html>