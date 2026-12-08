<?php
/**
 * blog-post.php — جزئیات پست وبلاگ
 * مسیر: public_html/blog-post.php
 */
require_once __DIR__ . '/config/init.php';

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    header('Location: /blog.php');
    exit;
}

/* ─────── پست ─────── */
$stmt = $pdo->prepare("
    SELECT p.*, c.title AS cat_title, c.slug AS cat_slug
    FROM posts p
    LEFT JOIN post_categories c ON c.id = p.category_id
    WHERE p.slug = :s AND p.status = 1
    LIMIT 1
");
$stmt->execute([':s' => $slug]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    include __DIR__ . '/404.php';
    exit;
}

/* ─────── افزایش بازدید ─────── */
try {
    $pdo->prepare("UPDATE posts SET views = COALESCE(views, 0) + 1 WHERE id = :id")
        ->execute([':id' => (int)$post['id']]);
} catch (Exception $e) {}

/* ─────── پست‌های مشابه ─────── */
$related = [];
try {
    $stmt = $pdo->prepare("
        SELECT p.title, p.slug, p.cover, p.published_at, c.title AS cat_title
        FROM posts p
        LEFT JOIN post_categories c ON c.id = p.category_id
        WHERE p.status = 1
          AND p.id != :id
          AND (:cid = 0 OR p.category_id = :cid)
        ORDER BY p.published_at DESC
        LIMIT 3
    ");
    $stmt->bindValue(':id', (int)$post['id'], PDO::PARAM_INT);
    $stmt->bindValue(':cid', (int)($post['category_id'] ?? 0), PDO::PARAM_INT);
    $stmt->execute();
    $related = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ─────── SEO ─────── */
$pageTitle = ($post['title'] ?? 'مقاله') . ' | آرایشی';
$pageDesc  = $post['excerpt'] ?? mb_substr(strip_tags($post['content'] ?? ''), 0, 160, 'UTF-8');
$canonical = 'https://moutab.ir/blog-post.php?slug=' . urlencode($slug);

/* ─────── helpers ─────── */
if (!function_exists('bp_img')) {
    function bp_img($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
    }
}

if (!function_exists('bp_date')) {
    function bp_date($datetime) {
        if (!$datetime) return '';
        $ts = strtotime($datetime);
        if (!$ts) return '';
        $months = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور',
                   'مهر','آبان','آذر','دی','بهمن','اسفند'];
        return date('d', $ts) . ' ' . $months[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
    }
}

$cover = bp_img($post['cover'] ?? '');

/* ─────── زمان تقریبی مطالعه ─────── */
$contentText = strip_tags($post['content'] ?? '');
$wordCount = count(preg_split('/\s+/u', trim($contentText), -1, PREG_SPLIT_NO_EMPTY));
$readTime = max(1, (int)ceil($wordCount / 200));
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
<meta name="robots" content="index, follow">
<link rel="canonical" href="<?= e($canonical) ?>">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">

<!-- OG -->
<meta property="og:type" content="article">
<meta property="og:title" content="<?= e($post['title']) ?>">
<meta property="og:description" content="<?= e($pageDesc) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<?php if ($cover): ?>
<meta property="og:image" content="https://moutab.ir<?= e($cover) ?>">
<?php endif; ?>

<?php
$cssFiles = ['base', 'header', 'blog', 'blog-list', 'footer', 'responsive'];
foreach ($cssFiles as $file) {
    $p = __DIR__ . '/assets/css/' . $file . '.css';
    if (file_exists($p)) {
        echo '<link rel="stylesheet" href="/assets/css/' . $file . '.css?v=' . filemtime($p) . '">' . PHP_EOL;
    }
}
?>

<!-- Structured Data -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Article",
  "headline": <?= json_encode($post['title'], JSON_UNESCAPED_UNICODE) ?>,
  "description": <?= json_encode($pageDesc, JSON_UNESCAPED_UNICODE) ?>,
  "datePublished": <?= json_encode(date('c', strtotime($post['published_at'] ?? 'now'))) ?>,
  "author": { "@type": "Organization", "name": "آرایشی" }
  <?php if ($cover): ?>
  ,"image": <?= json_encode('https://moutab.ir' . $cover) ?>
  <?php endif; ?>
}
</script>
</head>
<body>

<a href="#main" class="skip-link">رفتن به محتوای اصلی</a>

<?php include __DIR__ . '/components/header.php'; ?>

<main id="main">

<!-- ═══════ POST HEADER ═══════ -->
<section class="bp-header">
    <?php if ($cover): ?>
        <div class="bp-cover">
            <img src="<?= e($cover) ?>" alt="<?= e($post['title']) ?>">
            <div class="bp-cover-overlay"></div>
        </div>
    <?php endif; ?>

    <div class="bp-inner">
        <nav class="breadcrumb" aria-label="مسیر">
            <a href="/index.php">خانه</a>
            <span>/</span>
            <a href="/blog.php">وبلاگ</a>
            <?php if (!empty($post['cat_title'])): ?>
                <span>/</span>
                <a href="/blog.php?cat=<?= urlencode($post['cat_slug']) ?>">
                    <?= e($post['cat_title']) ?>
                </a>
            <?php endif; ?>
        </nav>

        <div class="bp-meta">
            <?php if (!empty($post['cat_title'])): ?>
                <a href="/blog.php?cat=<?= urlencode($post['cat_slug']) ?>" class="bp-cat-badge">
                    <?= e($post['cat_title']) ?>
                </a>
            <?php endif; ?>

            <span class="bp-meta-item">
                📅 <?= e(bp_date($post['published_at'])) ?>
            </span>

            <span class="bp-meta-item">
                ⏱ <?= $readTime ?> دقیقه مطالعه
            </span>

            <?php if (!empty($post['views'])): ?>
                <span class="bp-meta-item">
                    👁 <?= number_format((int)$post['views']) ?> بازدید
                </span>
            <?php endif; ?>
        </div>

        <h1 class="bp-title"><?= e($post['title']) ?></h1>

        <?php if (!empty($post['excerpt'])): ?>
            <p class="bp-excerpt"><?= e($post['excerpt']) ?></p>
        <?php endif; ?>
    </div>
</section>

<div class="bp-page">
    <div class="bp-inner">

        <!-- ═══════ CONTENT ═══════ -->
        <article class="bp-content">
            <?= $post['content'] /* HTML از ادمین - قابل اعتماد */ ?>
        </article>

        <!-- ═══════ SHARE ═══════ -->
        <div class="bp-share">
            <span class="bp-share-label">اشتراک‌گذاری:</span>
            <a href="https://t.me/share/url?url=<?= urlencode($canonical) ?>&text=<?= urlencode($post['title']) ?>"
               target="_blank" rel="noopener" class="bp-share-btn" aria-label="تلگرام">
                <svg viewBox="0 0 24 24" width="18" height="18">
                    <path d="m21 3-18 7 7 2 2 7 9-16Z" fill="none" stroke="currentColor" stroke-width="1.8"/>
                </svg>
            </a>
            <a href="https://wa.me/?text=<?= urlencode($post['title'] . ' ' . $canonical) ?>"
               target="_blank" rel="noopener" class="bp-share-btn" aria-label="واتساپ">
                <svg viewBox="0 0 24 24" width="18" height="18">
                    <path d="M20 11.5a8 8 0 0 1-11.8 7L4 20l1.5-4A8 8 0 1 1 20 11.5Z"
                          fill="none" stroke="currentColor" stroke-width="1.8"/>
                </svg>
            </a>
            <a href="https://twitter.com/intent/tweet?url=<?= urlencode($canonical) ?>&text=<?= urlencode($post['title']) ?>"
               target="_blank" rel="noopener" class="bp-share-btn" aria-label="توییتر">
                <svg viewBox="0 0 24 24" width="18" height="18">
                    <path d="M22 4 13 13m0 0-3 7 6-3L22 4Z" fill="none" stroke="currentColor" stroke-width="1.8"/>
                </svg>
            </a>
        </div>

        <!-- ═══════ RELATED ═══════ -->
        <?php if (!empty($related)): ?>
            <section class="bp-related">
                <h2 class="bp-related-title">مقالات مرتبط</h2>
                <div class="bp-related-grid">
                    <?php foreach ($related as $r):
                        $rImg = bp_img($r['cover'] ?? '');
                        $rLink = '/blog-post.php?slug=' . urlencode($r['slug']);
                    ?>
                        <a href="<?= e($rLink) ?>" class="bp-related-card">
                            <div class="bp-related-cover">
                                <?php if ($rImg): ?>
                                    <img src="<?= e($rImg) ?>" alt="<?= e($r['title']) ?>" loading="lazy">
                                <?php else: ?>
                                    <span>📝</span>
                                <?php endif; ?>
                            </div>
                            <div class="bp-related-info">
                                <?php if (!empty($r['cat_title'])): ?>
                                    <div class="bp-related-cat"><?= e($r['cat_title']) ?></div>
                                <?php endif; ?>
                                <h3 class="bp-related-name"><?= e($r['title']) ?></h3>
                                <div class="bp-related-date"><?= e(bp_date($r['published_at'])) ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- ═══════ BACK ═══════ -->
        <div class="bp-back">
            <a href="/blog.php" class="bp-back-btn">
                <svg viewBox="0 0 24 24" width="16" height="16">
                    <path d="m15 18-6-6 6-6" fill="none" stroke="currentColor"
                          stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>بازگشت به وبلاگ</span>
            </a>
        </div>

    </div>
</div>

</main>

<?php include __DIR__ . '/components/footer.php'; ?>

<?php
$jsFiles = ['theme', 'menu'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/assets/js/' . $file . '.js';
    if (file_exists($p)) {
        echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
    }
}
?>
</body>
</html>