<?php
/**
 * components/brands.php
 * اسلایدر برندها
 */

if (!isset($pdo) || !($pdo instanceof PDO)) return;

$brands = [];
try {
    $stmt = $pdo->query("
        SELECT id, name, logo, website
        FROM brands
        WHERE status = 1
        ORDER BY sort_order ASC, id ASC
        LIMIT 20
    ");
    $brands = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $brands = []; }

if (empty($brands)) return;

/** تابع عکس لوگو */
if (!function_exists('brand_img')) {
    function brand_img($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/../' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
    }
}
?>
<div class="brands-section">
    <div class="page-container">
        <div class="page-width">

            <div class="section-title">
                <h2 class="title">برندها</h2>
                <a href="/brands.php" class="view-more" title="مشاهده همه برندها">
                    <span class="value">مشاهده همه</span>
                    <span class="icon">
                        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">
                            <path d="m15 18-6-6 6-6" fill="none" stroke="currentColor"
                                  stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </a>
            </div>

            <div class="brands-swiper">
                <div class="swiper-wrapper">

                    <?php foreach ($brands as $b):
                        $logo = brand_img($b['logo']);
                        $link = !empty($b['website']) ? $b['website'] : '/products.php?brand=' . urlencode($b['name']);
                    ?>
                        <a href="<?= e($link) ?>"
                           class="swiper-slide brand-card"
                           title="<?= e($b['name']) ?>"
                           <?= !empty($b['website']) ? 'target="_blank" rel="noopener"' : '' ?>>

                            <?php if ($logo): ?>
                                <div class="brand-logo">
                                    <img src="<?= e($logo) ?>" alt="<?= e($b['name']) ?>" loading="lazy">
                                </div>
                            <?php else: ?>
                                <div class="brand-logo brand-logo-text">
                                    <span><?= e(mb_substr($b['name'], 0, 1)) ?></span>
                                </div>
                            <?php endif; ?>

                            <div class="brand-name"><?= e($b['name']) ?></div>

                        </a>
                    <?php endforeach; ?>

                </div>
            </div>

        </div>
    </div>
</div>