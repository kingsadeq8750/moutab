<?php
/**
 * components/blog.php
 * آخرین پست‌های وبلاگ
 */

if (!isset($pdo) || !($pdo instanceof PDO)) return;

$posts = [];
try {
    $stmt = $pdo->query("
        SELECT p.id, p.title, p.slug, p.excerpt, p.cover, p.published_at,
               c.title AS cat_title, c.slug AS cat_slug
        FROM posts p
        LEFT JOIN post_categories c ON c.id = p.category_id
        WHERE p.status = 1
        ORDER BY p.is_featured DESC, p.published_at DESC
        LIMIT 8
    ");
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $posts = []; }

if (empty($posts)) return;

/** تابع عکس */
if (!function_exists('post_img')) {
    function post_img($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/../' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
    }
}

/** تاریخ فارسی خوانا */
if (!function_exists('post_date_fa')) {
    function post_date_fa($datetime) {
        if (!$datetime) return '';
        $ts = strtotime($datetime);
        if (!$ts) return '';
        $months = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور',
                   'مهر','آبان','آذر','دی','بهمن','اسفند'];
        // تبدیل ساده (بدون جلالی دقیق)
        return date('d', $ts) . ' ' . $months[(int)date('n', $ts) - 1];
    }
}

/** رنگ تصادفی برای کارت‌های بدون عکس */
$palette = ['#b32a65', '#7a1a44', '#c6557b', '#5a3d4d', '#636369', '#2d2d33'];
?>
<div class="blog-latest">
    <div class="page-container">
        <div class="page-width">

            <div class="section-title">
                <h2 class="title">وبلاگ</h2>
                <a href="/blog.php" class="view-more" title="مشاهده همه مقالات">
                    <span class="value">مشاهده همه</span>
                    <span class="icon">
                        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">
                            <path d="m15 18-6-6 6-6" fill="none" stroke="currentColor"
                                  stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </a>
            </div>

            <div class="blog-swiper">
                <div class="swiper-wrapper">

                    <?php foreach ($posts as $i => $p):
                        $cover = post_img($p['cover'] ?? '');
                        $color = $palette[$i % count($palette)];
                        $link  = '/blog-post.php?slug=' . urlencode($p['slug']);
                    ?>
                        <div class="swiper-slide blog-card" style="--card-accent: <?= e($color) ?>;">

                            <a href="<?= e($link) ?>" class="blog-card-link" title="<?= e($p['title']) ?>">

                                <div class="blog-cover">
                                    <?php if ($cover): ?>
                                        <img src="<?= e($cover) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="blog-cover-placeholder">
                                            <span class="blog-cover-icon">📝</span>
                                        </div>
                                    <?php endif; ?>

                                    <div class="blog-overlay"></div>
                                </div>

                            </a>

                            <div class="blog-body">

                                <div class="blog-meta">
                                    <?php if (!empty($p['cat_title'])): ?>
                                        <a href="/blog.php?cat=<?= urlencode($p['cat_slug']) ?>"
                                           class="blog-cat">
                                            <?= e($p['cat_title']) ?>
                                        </a>
                                    <?php endif; ?>
                                    <span class="blog-date">
                                        <?= e(post_date_fa($p['published_at'])) ?>
                                    </span>
                                </div>

                                <a href="<?= e($link) ?>" title="<?= e($p['title']) ?>" class="blog-title-link">
                                    <h3 class="blog-title"><?= e($p['title']) ?></h3>
                                </a>

                                <?php if (!empty($p['excerpt'])): ?>
                                    <p class="blog-excerpt"><?= e($p['excerpt']) ?></p>
                                <?php endif; ?>

                            </div>

                        </div>
                    <?php endforeach; ?>

                </div>
            </div>

            <a href="/blog.php" class="blog-view-all-mobile" title="مشاهده همه مقالات">
                مشاهده همه مقالات
            </a>

        </div>
    </div>
</div>