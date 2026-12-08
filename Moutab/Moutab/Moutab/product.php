<?php
/**
 * product.php — صفحه جزئیات محصول
 * مسیر: public_html/product.php
 */
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/helpers/products.php';

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    header('Location: /products.php');
    exit;
}

/* ────── محصول ────── */
$stmt = $pdo->prepare("
    SELECT p.*, c.title AS cat_title, c.slug AS cat_slug
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.slug = :s AND p.status = 1
    LIMIT 1
");
$stmt->execute([':s' => $slug]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8">';
    echo '<title>محصول یافت نشد</title></head><body style="font-family:Tahoma;text-align:center;padding:60px">';
    echo '<h1>محصول یافت نشد</h1>';
    echo '<p><a href="/products.php">بازگشت به فروشگاه</a></p>';
    echo '</body></html>';
    exit;
}

/* ────── داده‌های جانبی ────── */
$images   = function_exists('get_product_images')
            ? get_product_images($pdo, (int)$product['id'], $product['image'] ?? '')
            : (($product['image'] ?? '') ? [$product['image']] : []);

$related  = function_exists('get_related_products')
            ? get_related_products($pdo, (int)$product['id'], (int)($product['category_id'] ?? 0), 6)
            : [];

$rating   = function_exists('get_product_rating')
            ? get_product_rating($pdo, (int)$product['id'])
            : ['avg' => 0, 'count' => 0];

$reviews  = function_exists('get_product_reviews')
            ? get_product_reviews($pdo, (int)$product['id'], 12)
            : [];

$hasSale    = !empty($product['sale_price']) && (int)$product['sale_price'] < (int)$product['price'];
$finalPrice = $hasSale ? (int)$product['sale_price'] : (int)$product['price'];
$oldPrice   = $hasSale ? (int)$product['price'] : 0;
$discount   = $hasSale && $oldPrice > 0 ? round(($oldPrice - $finalPrice) / $oldPrice * 100) : 0;
$inStock    = (int)($product['stock'] ?? 0) > 0;

/* ────── SEO ────── */
$pageTitle = ($product['title'] ?? 'محصول') . ' | آرایشی';
$pageDesc  = $product['short_description'] ?? '';
$canonical = 'https://moutab.ir/product.php?slug=' . urlencode($slug);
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
<link rel="canonical" href="<?= htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8') ?>">

<meta property="og:type" content="product">
<meta property="og:title" content="<?= htmlspecialchars($product['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
<meta property="og:description" content="<?= htmlspecialchars($pageDesc, ENT_QUOTES, 'UTF-8') ?>">
<meta property="og:url" content="<?= htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8') ?>">
<?php if (!empty($images[0])): ?>
<meta property="og:image" content="https://moutab.ir/<?= htmlspecialchars(ltrim($images[0], '/'), ENT_QUOTES, 'UTF-8') ?>">
<?php endif; ?>

<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">

<?php
/* Vendor CSS */
echo '<link rel="stylesheet" href="/assets/vendor/swiper-bundle.min.css">' . PHP_EOL;

/* Custom CSS */
$cssFiles = [
    'base', 'header', 'categories', 'products', 'product',
    'footer', 'swiper-theme', 'responsive'
];
foreach ($cssFiles as $file) {
    $p = __DIR__ . '/assets/css/' . $file . '.css';
    if (file_exists($p)) {
        echo '<link rel="stylesheet" href="/assets/css/' . $file . '.css?v=' . filemtime($p) . '">' . PHP_EOL;
    }
}
?>

<!-- Structured Data: Product -->
<script type="application/ld+json">
{
  "@context": "https://schema.org/",
  "@type": "Product",
  "name": <?= json_encode($product['title'], JSON_UNESCAPED_UNICODE) ?>,
  "description": <?= json_encode($product['short_description'] ?? '', JSON_UNESCAPED_UNICODE) ?>,
  "sku": "PR-<?= (int)$product['id'] ?>",
  "offers": {
    "@type": "Offer",
    "priceCurrency": "IRR",
    "price": <?= (int)$finalPrice ?>,
    "availability": "<?= $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' ?>",
    "url": <?= json_encode($canonical, JSON_UNESCAPED_UNICODE) ?>
  }
}
</script>
</head>
<body>

<a href="#main" class="skip-link">رفتن به محتوای اصلی</a>

<?php include __DIR__ . '/components/header.php'; ?>

<main id="main">

<!-- ═══════════ HERO تیره ═══════════ -->
<section class="product-hero">
    <div class="product-hero-inner">
        <div class="product-hero-icon">
            <?php if (!empty($images[0])): ?>
                <img src="/<?= htmlspecialchars(ltrim($images[0], '/'), ENT_QUOTES, 'UTF-8') ?>"
                     alt="<?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>">
            <?php else: ?>
                <span>🛍️</span>
            <?php endif; ?>
        </div>
        <div class="product-hero-cats">
            <?php if (!empty($product['cat_title'])): ?>
                <a href="/products.php?cat=<?= urlencode($product['cat_slug']) ?>">
                    <?= htmlspecialchars($product['cat_title'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="product-page">
    <div class="product-inner">

        <!-- ═══════════ BREADCRUMB ═══════════ -->
        <nav class="breadcrumb" aria-label="مسیر">
            <a href="/index.php">خانه</a>
            <span>/</span>
            <a href="/products.php">محصولات</a>
            <?php if (!empty($product['cat_title'])): ?>
                <span>/</span>
                <a href="/products.php?cat=<?= urlencode($product['cat_slug']) ?>">
                    <?= htmlspecialchars($product['cat_title'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endif; ?>
            <span>/</span>
            <span class="current"><?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?></span>
        </nav>

        <!-- ═══════════ LAYOUT اصلی ═══════════ -->
        <div class="product-layout">

            <!-- ───── گالری ───── -->
            <div class="product-gallery">

                <div class="gallery-main swiper" id="galleryMain">
                    <div class="swiper-wrapper">
                        <?php if (!empty($images)): ?>
                            <?php foreach ($images as $img): ?>
                                <div class="swiper-slide">
                                    <div class="gallery-img-wrapper">
                                        <img src="/<?= htmlspecialchars(ltrim($img, '/'), ENT_QUOTES, 'UTF-8') ?>"
                                             alt="<?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>">
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="swiper-slide">
                                <div class="gallery-img-wrapper gallery-placeholder">
                                    <span>🛍️</span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (count($images) > 1): ?>
                        <button type="button" class="gallery-nav gallery-prev" aria-label="قبلی">
                            <svg viewBox="0 0 24 24" width="18" height="18">
                                <path d="m15 18-6-6 6-6" fill="none" stroke="currentColor"
                                      stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                        <button type="button" class="gallery-nav gallery-next" aria-label="بعدی">
                            <svg viewBox="0 0 24 24" width="18" height="18">
                                <path d="m9 18 6-6-6-6" fill="none" stroke="currentColor"
                                      stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                    <?php endif; ?>
                </div>

                <?php if (count($images) > 1): ?>
                    <div class="gallery-thumbs swiper" id="galleryThumbs">
                        <div class="swiper-wrapper">
                            <?php foreach ($images as $img): ?>
                                <div class="swiper-slide">
                                    <img src="/<?= htmlspecialchars(ltrim($img, '/'), ENT_QUOTES, 'UTF-8') ?>" alt="">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

            </div>

            <!-- ───── اطلاعات ───── -->
            <div class="product-info">

                <h1 class="product-title"><?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?></h1>

                <div class="product-meta">
                    <?php if ($rating['count'] > 0): ?>
                        <div class="product-rating">
                            <span class="stars">
                                <?php
                                    $r = round($rating['avg']);
                                    $r = max(0, min(5, (int)$r));
                                    echo str_repeat('★', $r) . str_repeat('☆', 5 - $r);
                                ?>
                            </span>
                            <span class="rating-text">
                                <?= number_format($rating['avg'], 1) ?>
                                (<?= (int)$rating['count'] ?> نظر)
                            </span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($product['cat_title'])): ?>
                        <a href="/products.php?cat=<?= urlencode($product['cat_slug']) ?>" class="product-cat-badge">
                            <?= htmlspecialchars($product['cat_title'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (!empty($product['short_description'])): ?>
                    <p class="product-short-desc">
                        <?= htmlspecialchars($product['short_description'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>

                <!-- قیمت -->
                <div class="product-price-box">
                    <?php if ($hasSale): ?>
                        <div class="price-line">
                            <del class="old-price"><?= number_format($oldPrice) ?> تومان</del>
                            <?php if ($discount > 0): ?>
                                <span class="discount-badge">٪<?= $discount ?> تخفیف</span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <div class="price-line">
                        <strong class="final-price ss02"><?= number_format($finalPrice) ?></strong>
                        <span class="currency">تومان</span>
                    </div>
                </div>

                <!-- وضعیت موجودی -->
                <div class="product-stock <?= $inStock ? 'in-stock' : 'out-stock' ?>">
                    <span class="dot"></span>
                    <?php if ($inStock): ?>
                        <span>موجود در انبار (<?= (int)$product['stock'] ?> عدد)</span>
                    <?php else: ?>
                        <span>ناموجود</span>
                    <?php endif; ?>
                </div>

                <!-- فرم افزودن به سبد -->
                <?php if ($inStock): ?>
                    <form method="post" action="/cart-action.php" class="product-form" id="productForm">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                        <?php if (function_exists('csrf_field')) echo csrf_field(); ?>

                        <div class="qty-box">
                            <button type="button" class="qty-btn qty-minus" aria-label="کمتر">−</button>
                            <input type="number" name="quantity" value="1" min="1"
                                   max="<?= (int)$product['stock'] ?>" class="qty-input">
                            <button type="button" class="qty-btn qty-plus" aria-label="بیشتر">+</button>
                        </div>

                        <button type="submit" class="add-to-cart-btn">
                            <svg viewBox="0 0 24 24" width="20" height="20">
                                <path d="M6 6h15l-1.5 9h-12z" fill="none" stroke="currentColor"
                                      stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                <circle cx="9" cy="20" r="1.5" fill="currentColor"/>
                                <circle cx="18" cy="20" r="1.5" fill="currentColor"/>
                            </svg>
                            <span>افزودن به سبد خرید</span>
                        </button>
                    </form>
                <?php else: ?>
                    <div class="product-form out">
                        <button type="button" class="add-to-cart-btn disabled" disabled>
                            <span>محصول ناموجود است</span>
                        </button>
                    </div>
                <?php endif; ?>

                <!-- ویژگی‌های اعتماد -->
                <div class="product-features">
                    <div class="feature-item">
                        <span class="feature-icon">✓</span>
                        <span>ضمانت اصالت کالا</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">🚚</span>
                        <span>ارسال سریع</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">💬</span>
                        <span>پشتیبانی ۲۴/۷</span>
                    </div>
                    <div class="feature-item">
                        <span class="feature-icon">↩</span>
                        <span>۷ روز بازگشت</span>
                    </div>
                </div>

            </div>
        </div>

        <!-- ═══════════ TABS ═══════════ -->
        <div class="product-tabs">

            <div class="tabs-header">
                <button type="button" class="tab-btn active" data-tab="desc">توضیحات</button>
                <button type="button" class="tab-btn" data-tab="specs">مشخصات</button>
                <button type="button" class="tab-btn" data-tab="reviews">
                    نظرات <?= $rating['count'] > 0 ? '(' . (int)$rating['count'] . ')' : '' ?>
                </button>
            </div>

            <div class="tabs-content">

                <!-- توضیحات -->
                <div class="tab-panel active" data-panel="desc">
                    <?php if (!empty($product['description'])): ?>
                        <div class="tab-rich-text">
                            <?= nl2br(htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8')) ?>
                        </div>
                    <?php else: ?>
                        <p class="empty-tab">توضیحاتی برای این محصول ثبت نشده است.</p>
                    <?php endif; ?>
                </div>

                <!-- مشخصات -->
                <div class="tab-panel" data-panel="specs">
                    <table class="specs-table">
                        <tbody>
                            <tr>
                                <th>دسته‌بندی</th>
                                <td><?= htmlspecialchars($product['cat_title'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                            <tr>
                                <th>کد محصول</th>
                                <td><code>PR-<?= (int)$product['id'] ?></code></td>
                            </tr>
                            <tr>
                                <th>موجودی</th>
                                <td><?= (int)$product['stock'] ?> عدد</td>
                            </tr>
                            <?php if (!empty($product['badge'])): ?>
                                <tr>
                                    <th>برچسب</th>
                                    <td><?= htmlspecialchars($product['badge'], ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- نظرات -->
                <div class="tab-panel" data-panel="reviews">
                    <?php if (empty($reviews)): ?>
                        <p class="empty-tab">هنوز نظری برای این محصول ثبت نشده است.</p>
                    <?php else: ?>
                        <div class="reviews-list">
                            <?php foreach ($reviews as $r):
                                $stars = str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']);
                                $initial = mb_substr(trim($r['customer_name'] ?? 'کاربر'), 0, 1, 'UTF-8');
                            ?>
                                <div class="review-item">
                                    <div class="review-item-head">
                                        <div class="review-item-avatar">
                                            <span><?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <div>
                                            <div class="review-item-name">
                                                <?= htmlspecialchars($r['customer_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                            <?php if (!empty($r['customer_title'])): ?>
                                                <div class="review-item-title">
                                                    <?= htmlspecialchars($r['customer_title'], ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="review-item-stars"><?= $stars ?></div>
                                    <p class="review-item-text">
                                        <?= htmlspecialchars($r['comment'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>

        <!-- ═══════════ محصولات مشابه ═══════════ -->
        <?php if (!empty($related)): ?>
            <div class="product-related">
                <h2 class="related-title">محصولات مشابه</h2>
                <div class="related-swiper swiper">
                    <div class="swiper-wrapper">
                        <?php foreach ($related as $rp):
                            $rpImg = !empty($rp['image']) ? '/' . ltrim($rp['image'], '/') : '';
                            $rpHasSale = !empty($rp['sale_price']) && (int)$rp['sale_price'] < (int)$rp['price'];
                            $rpFinal = $rpHasSale ? (int)$rp['sale_price'] : (int)$rp['price'];
                            $rpOld = $rpHasSale ? (int)$rp['price'] : 0;
                        ?>
                            <div class="swiper-slide">
                                <a href="/product.php?slug=<?= urlencode($rp['slug']) ?>" class="rel-card">
                                    <div class="rel-image">
                                        <?php if ($rpImg): ?>
                                            <img src="<?= htmlspecialchars($rpImg, ENT_QUOTES, 'UTF-8') ?>"
                                                 alt="<?= htmlspecialchars($rp['title'], ENT_QUOTES, 'UTF-8') ?>"
                                                 loading="lazy">
                                        <?php else: ?>
                                            <span>🛍️</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="rel-body">
                                        <div class="rel-cat">
                                            <?= htmlspecialchars($rp['cat_title'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                        <div class="rel-title">
                                            <?= htmlspecialchars($rp['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                        <div class="rel-price">
                                            <?php if ($rpOld > 0): ?>
                                                <del><?= number_format($rpOld) ?></del>
                                            <?php endif; ?>
                                            <strong><?= number_format($rpFinal) ?> <span>تومان</span></strong>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="rel-nav">
                        <button type="button" class="rel-prev" aria-label="قبلی">‹</button>
                        <button type="button" class="rel-next" aria-label="بعدی">›</button>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

</main>

<?php include __DIR__ . '/components/footer.php'; ?>

<!-- Scripts -->
<script src="/assets/vendor/swiper-bundle.min.js" defer></script>
<?php
$jsFiles = ['menu', 'product'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/assets/js/' . $file . '.js';
    if (file_exists($p)) {
        echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
    }
}
?>
</body>
</html>