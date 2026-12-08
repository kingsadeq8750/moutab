<?php
/**
 * components/hero.php
 * اسلایدر: بنر بزرگ + ۲ کارت مربعی (بالاترین تخفیف + پرفروش)
 * + کارت‌های سه‌تایی با هاور (دسکتاپ: hover، موبایل: touch)
 */

if (!isset($pdo) || !($pdo instanceof PDO)) return;

/* ────── اسلایدهای بنر ────── */
$banners = [];
try {
    $stmt = $pdo->query("
        SELECT title, button_link, badge, image, thumb_image
        FROM slides WHERE status = 1
        ORDER BY sort_order ASC, id ASC LIMIT 4
    ");
    $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    try {
        $stmt = $pdo->query("
            SELECT title, button_link, badge, image
            FROM slides WHERE status = 1
            ORDER BY sort_order ASC, id ASC LIMIT 4
        ");
        $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($banners as &$b) $b['thumb_image'] = null;
        unset($b);
    } catch (Exception $e2) { $banners = []; }
}

/* ────── بالاترین تخفیف ────── */
$topDiscount = null;
try {
    $stmt = $pdo->query("
        SELECT p.id, p.title, p.slug, p.price, p.sale_price, p.image, c.title AS cat_title,
               (p.price - p.sale_price) AS discount
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.status = 1
          AND p.sale_price IS NOT NULL
          AND p.sale_price > 0
          AND p.sale_price < p.price
        ORDER BY discount DESC
        LIMIT 1
    ");
    $topDiscount = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Exception $e) {}

/* ────── پرفروش ────── */
$bestseller = null;
try {
    $stmt = $pdo->query("
        SELECT p.id, p.title, p.slug, p.price, p.sale_price, p.image, c.title AS cat_title
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.status = 1
        ORDER BY p.is_featured DESC, p.id ASC
        LIMIT 1
    ");
    $bestseller = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Exception $e) {}

/* ────── ۳ کارت multi ────── */
$cards = [];
try {
    $stmt = $pdo->query("
        SELECT p.id, p.title, p.slug, p.price, p.sale_price,
               p.image, c.title AS cat_title
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.status = 1
        ORDER BY p.is_featured DESC, p.created_at DESC
        LIMIT 3
    ");
    $cards = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $cards = []; }

if (empty($banners) && count($cards) < 3) return;

/** تابع عکس */
if (!function_exists('fir_img')) {
    function fir_img($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/../' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
    }
}
?>
<div class="index-carousel">
    <div class="page-container">
        <div class="page-width">
            <div class="main-carousel">
                <div class="swiper-wrapper">

                    <?php foreach ($banners as $b):
                        $bgImg = fir_img($b['image'] ?? '');
                        $thImg = fir_img($b['thumb_image'] ?? '') ?: $bgImg;
                        $link  = !empty($b['button_link']) ? $b['button_link'] : '/products.php';
                        $title = $b['title'] ?? '';
                        $badge = $b['badge'] ?? '';
                    ?>
                    <div class="swiper-slide slide single">
                        <div class="single-layout">

                            <!-- 🟫 بنر بزرگ -->
                            <div class="card-large slider">
                                <a href="<?= e($link) ?>" title="<?= e($title) ?>" class="banner-link">
                                    <div class="cover-image">
                                        <div class="media-container">
                                            <?php if ($bgImg): ?>
                                                <img src="<?= e($bgImg) ?>" alt="<?= e($title) ?>">
                                            <?php else: ?>
                                                <div class="banner-placeholder">
                                                    <div class="bp-inner">
                                                        <span class="bp-emoji">✨</span>
                                                        <span class="bp-text">بنر تبلیغاتی</span>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </a>
                                <div class="wrapper">
                                    <a href="<?= e($link) ?>" class="thumb-link">
                                        <div class="thumb">
                                            <div class="icon-container">
                                                <?php if ($thImg): ?>
                                                    <img src="<?= e($thImg) ?>" alt="<?= e($title) ?>">
                                                <?php else: ?>
                                                    <img src="/assets/svg/logo.svg" alt="">
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </a>
                                    <div class="details">
                                        <a href="<?= e($link) ?>" class="title-link">
                                            <h3 class="title"><?= e($title) ?></h3>
                                        </a>
                                        <?php if ($badge): ?>
                                            <div class="tags">
                                                <div class="tag font-weight ss02"><?= e($badge) ?></div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- 🟪 دو کارت مربعی سمت چپ (دسکتاپ) -->
                            <?php if ($topDiscount || $bestseller): ?>
                            <div class="side-cards">

                                <?php if ($topDiscount):
                                    $dImg = fir_img($topDiscount['image'] ?? '');
                                    $dPrice = (int)$topDiscount['sale_price'];
                                    $dOld = (int)$topDiscount['price'];
                                    $dPct = $dOld > 0 ? round(($dOld - $dPrice) / $dOld * 100) : 0;
                                    $dLink = '/product.php?slug=' . urlencode($topDiscount['slug']);
                                ?>
                                <a href="<?= e($dLink) ?>" class="side-card side-discount">
                                    <span class="side-badge">🔻 بالاترین تخفیف</span>
                                    <div class="side-image">
                                        <?php if ($dImg): ?>
                                            <img src="<?= e($dImg) ?>" alt="<?= e($topDiscount['title']) ?>">
                                        <?php else: ?>
                                            <span>🛍️</span>
                                        <?php endif; ?>
                                        <?php if ($dPct > 0): ?>
                                            <span class="side-percent">٪<?= $dPct ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="side-info">
                                        <div class="side-title"><?= e($topDiscount['title']) ?></div>
                                        <div class="side-price">
                                            <del><?= number_format($dOld) ?></del>
                                            <strong><?= number_format($dPrice) ?> <span>تومان</span></strong>
                                        </div>
                                    </div>
                                </a>
                                <?php endif; ?>

                                <?php if ($bestseller):
                                    $bImg = fir_img($bestseller['image'] ?? '');
                                    $bPrice = !empty($bestseller['sale_price']) ? (int)$bestseller['sale_price'] : (int)$bestseller['price'];
                                    $bOld = !empty($bestseller['sale_price']) ? (int)$bestseller['price'] : 0;
                                    $bLink = '/product.php?slug=' . urlencode($bestseller['slug']);
                                ?>
                                <a href="<?= e($bLink) ?>" class="side-card side-best">
                                    <span class="side-badge">🔥 پرفروش‌ترین</span>
                                    <div class="side-image">
                                        <?php if ($bImg): ?>
                                            <img src="<?= e($bImg) ?>" alt="<?= e($bestseller['title']) ?>">
                                        <?php else: ?>
                                            <span>🏆</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="side-info">
                                        <div class="side-title"><?= e($bestseller['title']) ?></div>
                                        <div class="side-price">
                                            <?php if ($bOld > 0): ?><del><?= number_format($bOld) ?></del><?php endif; ?>
                                            <strong><?= number_format($bPrice) ?> <span>تومان</span></strong>
                                        </div>
                                    </div>
                                </a>
                                <?php endif; ?>

                            </div>
                            <?php endif; ?>

                        </div>
                    </div>
                    <?php endforeach; ?>

                    <?php if (count($cards) >= 3): ?>
                    <div class="swiper-slide slide multiple">
                        <div class="aspect-ratio">
                            <div class="index-cards-wrapper">
                                <?php foreach ($cards as $c):
                                    $cImg   = fir_img($c['image'] ?? '');
                                    $cPrice = !empty($c['sale_price']) ? (int)$c['sale_price'] : (int)$c['price'];
                                    $cOld   = !empty($c['sale_price']) ? (int)$c['price'] : 0;
                                    $cLink  = '/product.php?slug=' . urlencode($c['slug']);
                                    $cTitle = $c['title'] ?? '';
                                    $cCat   = $c['cat_title'] ?? 'محصول';
                                    $cId    = (int)($c['id'] ?? 0);
                                ?>
                                <div class="i-card small slider">
                                    <div class="wrapper">

                                        <!-- 🖼️ محتوای عادی کارت (لینک‌دار) -->
                                        <a href="<?= e($cLink) ?>" class="card-link" title="<?= e($cTitle) ?>">
                                            <div class="thumb">
                                                <div class="icon-container">
                                                    <?php if ($cImg): ?>
                                                        <img src="<?= e($cImg) ?>" alt="<?= e($cTitle) ?>">
                                                    <?php else: ?>
                                                        <span style="font-size:32px">🛍️</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="details">
                                                <h3 class="title"><?= e($cTitle) ?></h3>
                                                <div class="price">
                                                    <?php if ($cOld > 0): ?>
                                                        <del class="old-price"><?= number_format($cOld) ?></del>
                                                    <?php endif; ?>
                                                    <span class="value ss02"><?= number_format($cPrice) ?></span>
                                                    <span class="currency">تومان</span>
                                                </div>
                                                <div class="tags">
                                                    <div class="tag font-weight ss02"><?= e($cCat) ?></div>
                                                </div>
                                            </div>
                                        </a>

                                        <!-- 🎬 لایه هاور -->
                                        <div class="hover-overlay">
                                            <div class="hover-title"><?= e($cTitle) ?></div>
                                            <div class="hover-actions">

                                                <!-- 🛒 افزودن به سبد -->
                                                <button type="button"
                                                        class="btn-cart"
                                                        data-product-id="<?= $cId ?>"
                                                        data-slug="<?= e($c['slug']) ?>"
                                                        onclick="addToCart(this, event);">
                                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none"
                                                         stroke="currentColor" stroke-width="2"
                                                         stroke-linecap="round" stroke-linejoin="round">
                                                        <circle cx="9" cy="21" r="1"/>
                                                        <circle cx="20" cy="21" r="1"/>
                                                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                                                    </svg>
                                                    <span>افزودن به سبد</span>
                                                </button>

                                                <!-- 👁️ مشاهده محصول -->
                                                <a href="<?= e($cLink) ?>" class="btn-view">
                                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none"
                                                         stroke="currentColor" stroke-width="2"
                                                         stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                        <circle cx="12" cy="12" r="3"/>
                                                    </svg>
                                                    <span>مشاهده محصول</span>
                                                </a>

                                            </div>
                                        </div>

                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
            <div class="pagination-wrapper">
                <div class="main-carousel-pagination"></div>
            </div>
        </div>
    </div>
</div>