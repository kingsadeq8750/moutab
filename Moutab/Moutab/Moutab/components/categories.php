<?php
/**
 * components/categories.php
 * دسته‌بندی‌های ویژه — عیناً فونت‌ایران
 */

if (!isset($pdo) || !($pdo instanceof PDO)) return;

/* ────── دسته‌ها + شمارش محصولات ────── */
$cats = [];
try {
    $stmt = $pdo->query("
        SELECT c.id, c.title, c.slug, c.icon,
               (SELECT COUNT(*) FROM products p
                WHERE p.category_id = c.id AND p.status = 1) AS products_count
        FROM categories c
        WHERE c.status = 1
        ORDER BY c.sort_order ASC, c.id ASC
        LIMIT 8
    ");
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // اگر ستون icon نبود، بدونش امتحان کن
    try {
        $stmt = $pdo->query("
            SELECT c.id, c.title, c.slug,
                   (SELECT COUNT(*) FROM products p
                    WHERE p.category_id = c.id AND p.status = 1) AS products_count
            FROM categories c
            WHERE c.status = 1
            ORDER BY c.id ASC
            LIMIT 8
        ");
        $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cats as &$c) $c['icon'] = null;
        unset($c);
    } catch (Exception $e2) { $cats = []; }
}

if (empty($cats)) return;

/** تابع مسیر آیکون */
if (!function_exists('cat_icon_url')) {
    function cat_icon_url($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/../' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
    }
}
?>
<div class="featured-categories">
    <div class="page-container">
        <div class="page-width">
            <div class="index-f-cats">
                <div class="swiper-wrapper">

                    <?php foreach ($cats as $c):
                        $iconUrl = cat_icon_url($c['icon']);
                        $link    = '/products.php?cat=' . urlencode($c['slug']);
                        $count   = (int)$c['products_count'];
                        $countFa = number_format($count);
                    ?>
                    <a href="<?= e($link) ?>"
                       class="swiper-slide item"
                       title="<?= e($c['title']) ?>">

                        <div class="start">
                            <div class="title">
                                <span>محصولات</span>
                                <span class="counter slot-hover ss02"><?= $countFa ?></span>
                            </div>
                            <div class="cat-name"><?= e($c['title']) ?></div>
                        </div>

                        <?php if ($iconUrl): ?>
                            <div class="icon">
                                <img src="<?= e($iconUrl) ?>" alt="<?= e($c['title']) ?>" loading="lazy">
                            </div>
                        <?php else: ?>
                            <div class="icon">
                                <img src="/assets/svg/logo.svg" alt="" loading="lazy">
                            </div>
                        <?php endif; ?>

                    </a>
                    <?php endforeach; ?>

                </div>
            </div>
        </div>
    </div>
</div>