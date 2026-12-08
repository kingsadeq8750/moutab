<?php
/**
 * components/reviews.php
 * اسلایدر نظرات مشتریان
 */

if (!isset($pdo) || !($pdo instanceof PDO)) return;

$reviews = [];
try {
    $stmt = $pdo->query("
        SELECT id, customer_name, customer_title, rating, comment, avatar
        FROM reviews
        WHERE is_approved = 1
        ORDER BY sort_order ASC, id DESC
        LIMIT 12
    ");
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $reviews = []; }

if (empty($reviews)) return;

/** تابع عکس آواتار */
if (!function_exists('review_img')) {
    function review_img($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/../' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
    }
}
?>
<div class="reviews-section">
    <div class="page-container">
        <div class="page-width">

            <div class="reviews-header">
                <div>
                    <small>صدای مشتریان</small>
                    <h2 class="reviews-title">نظر کسانی که خرید کرده‌اند</h2>
                </div>
                <div class="reviews-arrows">
                    <button type="button" class="rv-prev" aria-label="قبلی">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                            <path d="m15 18-6-6 6-6" fill="none" stroke="currentColor"
                                  stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <button type="button" class="rv-next" aria-label="بعدی">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                            <path d="m9 18 6-6-6-6" fill="none" stroke="currentColor"
                                  stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="reviews-swiper">
                <div class="swiper-wrapper">

                    <?php foreach ($reviews as $r):
                        $avatar = review_img($r['avatar'] ?? '');
                        $rating = max(1, min(5, (int)$r['rating']));
                        $stars  = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
                        $initial = mb_substr(trim($r['customer_name']), 0, 1, 'UTF-8');
                    ?>
                        <div class="swiper-slide review-card">

                            <div class="review-head">
                                <div class="review-avatar">
                                    <?php if ($avatar): ?>
                                        <img src="<?= e($avatar) ?>" alt="<?= e($r['customer_name']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <span class="avatar-initial"><?= e($initial) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="review-user">
                                    <div class="review-name"><?= e($r['customer_name']) ?></div>
                                    <?php if (!empty($r['customer_title'])): ?>
                                        <div class="review-role"><?= e($r['customer_title']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="review-stars" aria-label="امتیاز <?= $rating ?> از ۵">
                                <span class="stars-filled"><?= str_repeat('★', $rating) ?></span>
                                <span class="stars-empty"><?= str_repeat('★', 5 - $rating) ?></span>
                            </div>

                            <p class="review-text">
                                <?= e($r['comment']) ?>
                            </p>

                            <div class="review-quote" aria-hidden="true">”</div>

                        </div>
                    <?php endforeach; ?>

                </div>

                <div class="reviews-pagination"></div>
            </div>

        </div>
    </div>
</div>