<?php
/**
 * components/offer.php
 * بنر تخفیف ویژه
 */

if (!isset($pdo) || !($pdo instanceof PDO)) return;

$banners = [];
try {
    $stmt = $pdo->query("
        SELECT id, title, subtitle, button_text, button_link,
               desktop_image, mobile_image, bg_from, bg_to
        FROM promo_banners
        WHERE status = 1
        ORDER BY sort_order ASC, id ASC
        LIMIT 2
    ");
    $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $banners = []; }

if (empty($banners)) return;

/** تابع عکس */
if (!function_exists('offer_img')) {
    function offer_img($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/../' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
    }
}
?>
<div class="offer-banner">
    <div class="page-container">
        <div class="page-width">

            <?php foreach ($banners as $i => $b):
                $bgFrom = $b['bg_from'] ?: '#b32a65';
                $bgTo   = $b['bg_to']   ?: '#7a1a44';
                $dImg   = offer_img($b['desktop_image'] ?? '');
                $mImg   = offer_img($b['mobile_image']  ?? '');
                $link   = $b['button_link'] ?: '/products.php';
            ?>
            <a href="<?= e($link) ?>"
               class="offer-card <?= $i > 0 ? 'offer-card-alt' : '' ?>"
               style="--offer-from: <?= e($bgFrom) ?>; --offer-to: <?= e($bgTo) ?>;">

                <div class="offer-content">
                    <?php if (!empty($b['title'])): ?>
                        <h2 class="offer-title"><?= e($b['title']) ?></h2>
                    <?php endif; ?>

                    <?php if (!empty($b['subtitle'])): ?>
                        <p class="offer-subtitle"><?= e($b['subtitle']) ?></p>
                    <?php endif; ?>

                    <?php if (!empty($b['button_text'])): ?>
                        <span class="offer-btn">
                            <span><?= e($b['button_text']) ?></span>
                            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                                <path d="m15 18-6-6 6-6" fill="none" stroke="currentColor"
                                      stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($dImg || $mImg): ?>
                <div class="offer-media">
                    <?php if ($dImg && $mImg): ?>
                        <picture>
                            <source media="(min-width: 768px)" srcset="<?= e($dImg) ?>">
                            <source media="(max-width: 767px)" srcset="<?= e($mImg) ?>">
                            <img src="<?= e($dImg) ?>" alt="<?= e($b['title'] ?? '') ?>">
                        </picture>
                    <?php else: ?>
                        <img src="<?= e($dImg ?: $mImg) ?>" alt="<?= e($b['title'] ?? '') ?>">
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div class="offer-deco" aria-hidden="true">
                    <span class="deco-circle deco-1"></span>
                    <span class="deco-circle deco-2"></span>
                    <span class="deco-circle deco-3"></span>
                    <span class="deco-emoji">🎁</span>
                </div>
                <?php endif; ?>

            </a>
            <?php endforeach; ?>

        </div>
    </div>
</div>