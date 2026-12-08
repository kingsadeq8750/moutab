<?php
/**
 * components/products.php — پرفروش‌ترین محصولات
 */
if (!function_exists('e')) {
    $__init = __DIR__ . '/../config/init.php';
    if (file_exists($__init)) require_once $__init;
}

if (!isset($pdo) || !($pdo instanceof PDO)) return;

// ───── پرفروش‌ترین محصولات ─────
$products = [];
try {
    $stmt = $pdo->query("
        SELECT id, title, slug, price, sale_price, image, badge, stock, is_featured
        FROM products
        WHERE status = 1
        ORDER BY is_featured DESC, id DESC
        LIMIT 8
    ");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) { $products = []; }

if (empty($products)) return;

// تابع عکس
if (!function_exists('prod_img')) {
    function prod_img($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/../' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
    }
}
?>
<div class="latest-products">
    <div class="page-container">
        <div class="page-width">

            <div class="section-title">
                <h2 class="title">پرفروش‌ترین‌ها</h2>
                <a href="/products.php" class="view-more">
                    <span class="value">مشاهده همه</span>
                    <span class="icon">
                        <svg viewBox="0 0 24 24" width="16" height="16">
                            <path d="m15 18-6-6 6-6" fill="none" stroke="currentColor"
                                  stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </a>
            </div>

            <div class="cards-wrapper">
                <?php foreach ($products as $p):
                    $img = prod_img($p['image'] ?? '');
                    $hasSale = !empty($p['sale_price']) && (int)$p['sale_price'] < (int)$p['price'];
                    $final = $hasSale ? (int)$p['sale_price'] : (int)$p['price'];
                    $old   = $hasSale ? (int)$p['price'] : 0;
                    $disc  = $hasSale && $old > 0 ? round(($old - $final) / $old * 100) : 0;
                    $inSt  = (int)($p['stock'] ?? 0) > 0;
                    $link  = '/product.php?slug=' . urlencode($p['slug']);
                ?>
                    <div class="card small">
                        <div class="wrapper">
                            <a href="<?= e($link) ?>" class="card-link">
                                <div class="thumb">
                                    <?php if ($disc > 0): ?>
                                        <span class="discount-badge">٪<?= $disc ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($p['badge'])): ?>
                                        <span class="badge"><?= e($p['badge']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($img): ?>
                                        <img src="<?= e($img) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <span class="no-image">🛍️</span>
                                    <?php endif; ?>
                                    <?php if (!$inSt): ?>
                                        <div class="out-of-stock">ناموجود</div>
                                    <?php endif; ?>
                                </div>
                            </a>
                            <div class="details">
                                <a href="<?= e($link) ?>" class="details-link">
                                    <h3 class="title"><?= e($p['title']) ?></h3>
                                </a>
                                <div class="price">
                                    <?php if ($old > 0): ?>
                                        <del class="old-price"><?= number_format($old) ?></del>
                                    <?php endif; ?>
                                    <span class="value"><?= number_format($final) ?></span>
                                    <span class="currency">تومان</span>
                                </div>
                                <?php if ($inSt): ?>
                                    <button type="button" class="add-to-cart" data-add-cart="<?= (int)$p['id'] ?>">
                                        <svg viewBox="0 0 24 24" width="16" height="16">
                                            <path d="M6 6h15l-1.5 9h-12z" fill="none" stroke="currentColor"
                                                  stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                            <circle cx="9" cy="20" r="1.5" fill="currentColor"/>
                                            <circle cx="18" cy="20" r="1.5" fill="currentColor"/>
                                        </svg>
                                        <span>افزودن به سبد</span>
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="add-to-cart disabled" disabled>
                                        <span>ناموجود</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>