<?php
/**
 * admin/_header.php
 * لایوت ادمین — بالای صفحه
 */
if (!defined('ADMIN_INC')) define('ADMIN_INC', true);

$adminUser = admin_user();
$currentFile = basename($_SERVER['PHP_SELF'] ?? '');

$adminMenu = [
    ['file' => 'index.php',       'title' => 'داشبورد',          'icon' => 'home'],
    ['file' => 'reports.php',     'title' => 'گزارشات',           'icon' => 'chart'],  // ← این خط
    ['file' => 'products.php',    'title' => 'محصولات',           'icon' => 'box'],
    ['file' => 'categories.php',  'title' => 'دسته‌بندی‌ها',      'icon' => 'folder'],
    ['file' => 'slides.php',      'title' => 'اسلایدر',           'icon' => 'image'],
    ['file' => 'brands.php',      'title' => 'برندها',            'icon' => 'tag'],
    ['file' => 'coupons.php',     'title' => 'کدهای تخفیف',       'icon' => 'tag'],
    ['file' => 'orders.php',      'title' => 'سفارش‌ها',          'icon' => 'cart'],
    ['file' => 'users.php',       'title' => 'کاربران',           'icon' => 'user'],
    ['file' => 'reviews.php',     'title' => 'نظرات',             'icon' => 'chat'],
    ['file' => 'posts.php',       'title' => 'وبلاگ',             'icon' => 'edit'],
];

function admin_menu_icon($name) {
    $icons = [
        'home'   => '<path d="M3 10.5 12 3l9 7.5V21H3V10.5Z"/><path d="M9 21v-7h6v7"/>',
        'box'    => '<path d="M4 8h16l-1 12H5L4 8Z"/><path d="M8 8a4 4 0 0 1 8 0"/>',
      'chart'  => '<path d="M3 3v18h18"/><path d="m7 14 4-4 4 3 5-6"/>',
        'folder' => '<path d="M3 6a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6Z"/>',
        'image'  => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 18-5-5-9 9"/>',
        'tag'    => '<path d="m20 12-8 8-9-9V3h8l9 9Z"/><circle cx="7.5" cy="7.5" r="1"/>',
        'cart'   => '<path d="M6 6h15l-1.5 9h-12z"/><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c.8-4 3.5-6 8-6s7.2 2 8 6"/>',
        'chat'   => '<path d="M21 12a8 8 0 0 1-12.5 6.7L3 21l2.3-5.5A8 8 0 1 1 21 12Z"/>',
        'edit'   => '<path d="M12 20h9"/><path d="m16.5 3.5 4 4L7 21H3v-4L16.5 3.5Z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'store'  => '<path d="M3 9v11h18V9"/><path d="M3 9l2-6h14l2 6"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/>',
    ];
    return $icons[$name] ?? $icons['home'];
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($pageTitle ?? 'پنل مدیریت', ENT_QUOTES, 'UTF-8') ?></title>
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="<?= function_exists('csrf_token') ? csrf_token() : '' ?>">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">
<link rel="stylesheet" href="/admin/assets/admin.css?v=<?= @filemtime(__DIR__ . '/assets/admin.css') ?: time() ?>">
</head>
<body>

<div class="admin-layout">

    <!-- ═══════════ SIDEBAR ═══════════ -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="admin-brand">
            <div class="admin-brand-name">آرایشی</div>
            <div class="admin-brand-sub">ADMIN PANEL</div>
        </div>

        <?php if ($adminUser): ?>
        <div class="admin-user-box">
            <div class="name"><?= htmlspecialchars($adminUser['name'] ?: $adminUser['username'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="role">مدیر سیستم</div>
        </div>
        <?php endif; ?>

        <nav class="admin-nav">
            <?php foreach ($adminMenu as $m):
                $active = ($currentFile === $m['file']) ? 'active' : '';
            ?>
                <a href="/admin/<?= htmlspecialchars($m['file'], ENT_QUOTES, 'UTF-8') ?>" class="<?= $active ?>">
                    <svg viewBox="0 0 24 24"><?= admin_menu_icon($m['icon']) ?></svg>
                    <span><?= htmlspecialchars($m['title'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endforeach; ?>

            <div class="admin-nav-divider"></div>

            <a href="/" target="_blank">
                <svg viewBox="0 0 24 24"><?= admin_menu_icon('store') ?></svg>
                <span>مشاهده فروشگاه</span>
            </a>
            <a href="/admin/logout.php" class="nav-danger">
                <svg viewBox="0 0 24 24"><?= admin_menu_icon('logout') ?></svg>
                <span>خروج</span>
            </a>
        </nav>
    </aside>

    <!-- ═══════════ MAIN ═══════════ -->
    <main class="admin-main">

        <header class="admin-topbar">
            <div style="display:flex;align-items:center;gap:12px">
                <button type="button" class="admin-menu-toggle" id="adminMenuToggle" aria-label="منو">
                    <span></span><span></span><span></span>
                </button>
                <h1><?= htmlspecialchars($pageTitle ?? 'داشبورد', ENT_QUOTES, 'UTF-8') ?></h1>
            </div>

            <div class="actions">
                <?php if (!empty($topbarAction)) echo $topbarAction; ?>
            </div>
        </header>

        <div class="admin-content">
            <?php
                $flash = admin_take_flash();
                if ($flash):
            ?>
                <div class="admin-flash <?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($flash['type'] === 'success'): ?>✓<?php endif; ?>
                    <?php if ($flash['type'] === 'error'): ?>⚠<?php endif; ?>
                    <span><?= htmlspecialchars($flash['msg'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>