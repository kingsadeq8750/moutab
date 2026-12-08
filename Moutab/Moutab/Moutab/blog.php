<?php
/**
 * blog.php — صفحه اصلی وبلاگ
 * مسیر: public_html/blog.php
 */
require_once __DIR__ . '/config/init.php';

/* ─────── ورودی‌ها ─────── */
$catSlug = trim($_GET['cat'] ?? '');
$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;

/* ─────── دسته‌ها ─────── */
$categories = [];
try {
    $categories = $pdo->query("
        SELECT c.id, c.title, c.slug,
               (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id AND p.status = 1) AS posts_count
        FROM post_categories c
        WHERE c.status = 1
        ORDER BY c.sort_order ASC, c.id ASC
    ")->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ─────── دسته فعلی ─────── */
$currentCategory = null;
if ($catSlug !== '') {
    foreach ($categories as $c) {
        if ($c['slug'] === $catSlug) {
            $currentCategory = $c;
            break;
        }
    }
}

/* ─────── شرط‌ها ─────── */
$where = ["p.status = 1"];
$params = [];

if ($currentCategory) {
    $where[] = "p.category_id = :cid";
    $params[':cid'] = (int)$currentCategory['id'];
}

if ($search !== '') {
    $where[] = "(p.title LIKE :q OR p.excerpt LIKE :q2)";
    $params[':q']  = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}

$whereSql = implode(' AND ', $where);

/* ─────── شمارش ─────── */
$total = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM posts p WHERE $whereSql");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
} catch (Exception $e) {}
$pages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

/* ─────── پست‌ها ─────── */
$posts = [];
try {
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.slug, p.excerpt, p.cover, p.published_at, p.is_featured,
               c.title AS cat_title, c.slug AS cat_slug
        FROM posts p
        LEFT JOIN post_categories c ON c.id = p.category_id
        WHERE $whereSql
        ORDER BY p.is_featured DESC, p.published_at DESC, p.id DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ─────── SEO ─────── */
$pageTitle = $currentCategory
    ? $currentCategory['title'] . ' — وبلاگ | آرایشی'
    : 'وبلاگ | آرایشی';
$pageDesc = $currentCategory
    ? 'مقالات دسته ' . $currentCategory['title']
    : 'مقالات آموزشی، مراقبت پوست و مو و ترندهای زیبایی';

/* ─────── helpers ─────── */
if (!function_exists('blog_img')) {
    function blog_img($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
    }
}

if (!function_exists('blog_date')) {
    function blog_date($datetime) {
        if (!$datetime) return '';
        $ts = strtotime($datetime);
        if (!$ts) return '';
        $months = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور',
                   'مهر','آبان','آذر','دی','بهمن','اسفند'];
        return date('d', $ts) . ' ' . $months[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
    }
}

if (!function_exists('blog_url')) {
    function blog_url(array $override = []) {
        $params = array_merge($_GET, $override);
        $params = array_filter($params, function ($v) {
            return $v !== '' && $v !== null && $v !== 0;
        });
        return '/blog.php' . ($params ? '?' . http_build_query($params) : '');
    }
}

$palette = ['#b32a65', '#7a1a44', '#c6557b', '#5a3d4d', '#636369', '#2d2d33'];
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
<link rel="canonical" href="https://moutab.ir<?= e(blog_url(['page' => null])) ?>">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">

<?php
$cssFiles = ['base', 'header', 'blog', 'blog-list', 'footer', 'responsive'];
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

<!-- ═══════ HEADER ═══════ -->
<section class="bl-header">
    <div class="bl-inner">
        <nav class="breadcrumb" aria-label="مسیر">
            <a href="/index.php">خانه</a>
            <span>/</span>
            <?php if ($currentCategory): ?>
                <a href="/blog.php">وبلاگ</a>
                <span>/</span>
                <span class="current"><?= e($currentCategory['title']) ?></span>
            <?php else: ?>
                <span class="current">وبلاگ</span>
            <?php endif; ?>
        </nav>

        <div class="bl-head-info">
            <h1 class="bl-title">
                <?= $currentCategory ? e($currentCategory['title']) : 'وبلاگ آرایشی' ?>
            </h1>
            <div class="bl-count">
                <?= number_format($total) ?> مقاله
            </div>
        </div>

        <!-- جستجو -->
        <form action="/blog.php" method="get" class="bl-search">
            <?php if ($currentCategory): ?>
                <input type="hidden" name="cat" value="<?= e($catSlug) ?>">
            <?php endif; ?>
            <input type="search" name="q" value="<?= e($search) ?>"
                   placeholder="جستجو در مقالات..."
                   aria-label="جستجو">
            <button type="submit" aria-label="جستجو">
                <svg viewBox="0 0 24 24" width="18" height="18">
                    <circle cx="11" cy="11" r="6" fill="none" stroke="currentColor" stroke-width="2"/>
                    <path d="m16 16 5 5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </button>
        </form>
    </div>
</section>

<div class="bl-page">
    <div class="bl-inner">
        <div class="bl-layout">

            <!-- ═══════ SIDEBAR ═══════ -->
            <aside class="bl-sidebar">

                <!-- دسته‌ها -->
                <div class="bl-box">
                    <h3 class="bl-box-title">دسته‌بندی‌ها</h3>
                    <ul class="bl-cats">
                        <li>
                            <a href="/blog.php" class="<?= !$currentCategory ? 'active' : '' ?>">
                                <span>همه مقالات</span>
                                <span class="count">
                                    <?= number_format(array_sum(array_column($categories, 'posts_count'))) ?>
                                </span>
                            </a>
                        </li>
                        <?php foreach ($categories as $c): ?>
                            <li>
                                <a href="<?= e(blog_url(['cat' => $c['slug'], 'page' => null])) ?>"
                                   class="<?= $currentCategory && $currentCategory['id'] == $c['id'] ? 'active' : '' ?>">
                                    <span><?= e($c['title']) ?></span>
                                    <span class="count"><?= number_format((int)$c['posts_count']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- آخرین مقالات -->
                <?php
                $latestPosts = [];
                try {
                    $stmt = $pdo->query("
                        SELECT title, slug, cover, published_at
                        FROM posts WHERE status = 1
                        ORDER BY published_at DESC LIMIT 5
                    ");
                    $latestPosts = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                } catch (Exception $e) {}
                ?>
                <?php if (!empty($latestPosts)): ?>
                <div class="bl-box">
                    <h3 class="bl-box-title">آخرین مقالات</h3>
                    <ul class="bl-latest">
                        <?php foreach ($latestPosts as $lp):
                            $lpImg = blog_img($lp['cover'] ?? '');
                        ?>
                            <li>
                                <a href="/blog-post.php?slug=<?= urlencode($lp['slug']) ?>">
                                    <div class="bl-latest-img">
                                        <?php if ($lpImg): ?>
                                            <img src="<?= e($lpImg) ?>" alt="<?= e($lp['title']) ?>" loading="lazy">
                                        <?php else: ?>
                                            <span>📝</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="bl-latest-info">
                                        <div class="bl-latest-title"><?= e($lp['title']) ?></div>
                                        <div class="bl-latest-date"><?= e(blog_date($lp['published_at'])) ?></div>
                                    </div>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

            </aside>

            <!-- ═══════ MAIN ═══════ -->
            <section class="bl-main">

                <?php if (empty($posts)): ?>
                    <div class="bl-empty">
                        <div class="bl-empty-icon">📝</div>
                        <h3>مقاله‌ای یافت نشد</h3>
                        <p>هنوز مقاله‌ای در این بخش منتشر نشده.</p>
                        <a href="/blog.php" class="bl-empty-btn">مشاهده همه مقالات</a>
                    </div>
                <?php else: ?>

                    <div class="bl-grid">
                        <?php foreach ($posts as $i => $p):
                            $img = blog_img($p['cover'] ?? '');
                            $color = $palette[$i % count($palette)];
                            $link  = '/blog-post.php?slug=' . urlencode($p['slug']);
                        ?>
                            <article class="bl-card" style="--card-accent: <?= e($color) ?>;">

                                <?php if (!empty($p['is_featured'])): ?>
                                    <span class="bl-featured-badge">⭐ ویژه</span>
                                <?php endif; ?>

                                <a href="<?= e($link) ?>" class="bl-card-cover">
                                    <?php if ($img): ?>
                                        <img src="<?= e($img) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="bl-card-cover-placeholder">
                                            <span>📝</span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="bl-card-overlay"></div>
                                </a>

                                <div class="bl-card-body">

                                    <div class="bl-card-meta">
                                        <?php if (!empty($p['cat_title'])): ?>
                                            <a href="<?= e(blog_url(['cat' => $p['cat_slug'], 'page' => null])) ?>"
                                               class="bl-card-cat">
                                                <?= e($p['cat_title']) ?>
                                            </a>
                                        <?php endif; ?>
                                        <span class="bl-card-date">
                                            <?= e(blog_date($p['published_at'])) ?>
                                        </span>
                                    </div>

                                    <a href="<?= e($link) ?>" class="bl-card-title-link">
                                        <h2 class="bl-card-title"><?= e($p['title']) ?></h2>
                                    </a>

                                    <?php if (!empty($p['excerpt'])): ?>
                                        <p class="bl-card-excerpt"><?= e($p['excerpt']) ?></p>
                                    <?php endif; ?>

                                    <a href="<?= e($link) ?>" class="bl-card-more">
                                        <span>ادامه مطلب</span>
                                        <svg viewBox="0 0 24 24" width="14" height="14">
                                            <path d="m15 18-6-6 6-6" fill="none" stroke="currentColor"
                                                  stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </a>

                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <!-- ═══════ PAGINATION ═══════ -->
                    <?php if ($pages > 1): ?>
                        <nav class="bl-pagination" aria-label="صفحه‌بندی">
                            <?php if ($page > 1): ?>
                                <a href="<?= e(blog_url(['page' => $page - 1])) ?>" class="pg-btn">‹</a>
                            <?php else: ?>
                                <span class="pg-btn disabled">‹</span>
                            <?php endif; ?>

                            <?php
                                $start = max(1, $page - 2);
                                $end   = min($pages, $page + 2);
                                if ($start > 1) {
                                    echo '<a class="pg-num" href="' . e(blog_url(['page' => 1])) . '">1</a>';
                                    if ($start > 2) echo '<span class="pg-dots">…</span>';
                                }
                                for ($i = $start; $i <= $end; $i++) {
                                    $isCur = $i === $page;
                                    echo '<a class="pg-num' . ($isCur ? ' active' : '') . '" href="' . e(blog_url(['page' => $i])) . '">' . $i . '</a>';
                                }
                                if ($end < $pages) {
                                    if ($end < $pages - 1) echo '<span class="pg-dots">…</span>';
                                    echo '<a class="pg-num" href="' . e(blog_url(['page' => $pages])) . '">' . $pages . '</a>';
                                }
                            ?>

                            <?php if ($page < $pages): ?>
                                <a href="<?= e(blog_url(['page' => $page + 1])) ?>" class="pg-btn">›</a>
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

<?php include __DIR__ . '/components/footer.php'; ?>

<script src="/assets/vendor/swiper-bundle.min.js" defer></script>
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