<?php
/**
 * auth/account.php — پنل کاربری
 * مسیر: public_html/auth/account.php
 */
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../helpers/account.php';

auth_require();

$user = auth_user();
if (!$user) {
    header('Location: /auth/login.php');
    exit;
}

$userId = (int)$user['id'];

/* ─────── تب فعال ─────── */
$tab = $_GET['tab'] ?? 'dashboard';
$allowedTabs = ['dashboard', 'orders', 'addresses', 'profile'];
if (!in_array($tab, $allowedTabs, true)) $tab = 'dashboard';

/* ─────── آمار ─────── */
$stats = get_user_stats($pdo, $userId);

/* ─────── داده‌های تب فعلی ─────── */
$orders    = [];
$addresses = [];

if ($tab === 'dashboard' || $tab === 'orders') {
    $orders = get_user_orders($pdo, $userId, 20, 0);
}

if ($tab === 'addresses') {
    $addresses = get_user_addresses($pdo, $userId);
}

/* ─────── SEO ─────── */
$pageTitle = 'حساب کاربری | آرایشی';
$initial = mb_substr(trim($user['name'] ?: $user['phone']), 0, 1, 'UTF-8');

/* ─────── URL helper ─────── */
function account_url(array $override = []) {
    $params = array_merge($_GET, $override);
    $params = array_filter($params, function ($v) {
        return $v !== '' && $v !== null;
    });
    return '/auth/account.php' . ($params ? '?' . http_build_query($params) : '');
}

/* ─────── آیکون‌ها ─────── */
$menuItems = [
    ['tab' => 'dashboard', 'title' => 'داشبورد',     'icon' => '<path d="M3 10.5 12 3l9 7.5V21H3V10.5Z"/><path d="M9 21v-7h6v7"/>'],
    ['tab' => 'orders',    'title' => 'سفارش‌ها',    'icon' => '<path d="M6 6h15l-1.5 9h-12z"/><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/>', 'badge' => $stats['orders_count']],
    ['tab' => 'addresses', 'title' => 'آدرس‌ها',     'icon' => '<circle cx="12" cy="10" r="3"/><path d="M12 2a8 8 0 0 0-8 8c0 5.4 8 12 8 12s8-6.6 8-12a8 8 0 0 0-8-8Z"/>'],
    ['tab' => 'profile',   'title' => 'اطلاعات من',  'icon' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c.8-4 3.5-6 8-6s7.2 2 8 6"/>'],
];
?>
<!doctype html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#b32a65">
<meta name="color-scheme" content="light dark">
<meta name="csrf-token" content="<?= csrf_token() ?>">
<title><?= e($pageTitle) ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">

<?php
$cssFiles = ['base', 'header', 'account', 'footer', 'responsive'];
foreach ($cssFiles as $file) {
    $p = __DIR__ . '/../assets/css/' . $file . '.css';
    if (file_exists($p)) {
        echo '<link rel="stylesheet" href="/assets/css/' . $file . '.css?v=' . filemtime($p) . '">' . PHP_EOL;
    }
}
?>
</head>
<body>

<a href="#main" class="skip-link">رفتن به محتوای اصلی</a>

<?php include __DIR__ . '/../components/header.php'; ?>

<main id="main">
<div class="account-page">
    <div class="account-inner">

        <!-- ═══════ تب‌های موبایل ═══════ -->
        <nav class="account-tabs-mobile">
            <?php foreach ($menuItems as $m): ?>
                <a href="<?= e(account_url(['tab' => $m['tab']])) ?>"
                   class="<?= $tab === $m['tab'] ? 'active' : '' ?>">
                    <?= e($m['title']) ?>
                    <?php if (!empty($m['badge'])): ?>
                        (<?= (int)$m['badge'] ?>)
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="account-layout">

            <!-- ═══════ SIDEBAR ═══════ -->
            <aside class="account-sidebar">

                <!-- کاربر -->
                <div class="account-user">
                    <div class="account-avatar"><?= e($initial) ?></div>
                    <div class="account-user-info">
                        <div class="account-user-name">
                            <?= e($user['name'] ?: 'کاربر عزیز') ?>
                        </div>
                        <div class="account-user-phone" dir="ltr">
                            <?= e($user['phone'] ?? '') ?>
                        </div>
                    </div>
                </div>

                <!-- منو -->
                <nav class="account-nav">
                    <?php foreach ($menuItems as $m): ?>
                        <a href="<?= e(account_url(['tab' => $m['tab']])) ?>"
                           class="account-nav-link <?= $tab === $m['tab'] ? 'active' : '' ?>">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none"
                                 stroke="currentColor" stroke-width="1.8"
                                 stroke-linecap="round" stroke-linejoin="round">
                                <?= $m['icon'] ?>
                            </svg>
                            <span><?= e($m['title']) ?></span>
                            <?php if (!empty($m['badge'])): ?>
                                <span class="nav-badge"><?= (int)$m['badge'] ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>

                    <div class="account-nav-divider"></div>

                    <a href="/auth/logout.php" class="account-nav-link account-nav-danger">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none"
                             stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <path d="m16 17 5-5-5-5M21 12H9"/>
                        </svg>
                        <span>خروج از حساب</span>
                    </a>
                </nav>
            </aside>

            <!-- ═══════ MAIN ═══════ -->
            <div class="account-main">

                <?php if ($tab === 'dashboard'): ?>

                    <!-- ═══════ DASHBOARD ═══════ -->
                    <div class="account-panel">
                        <div class="panel-head">
                            <div class="panel-head-row">
                                <div>
                                    <h1 class="panel-title">سلام <?= e($user['name'] ?: 'کاربر عزیز') ?> 👋</h1>
                                    <p class="panel-sub">به پنل کاربری خوش آمدید</p>
                                </div>
                            </div>
                        </div>

                        <!-- آمار -->
                        <div class="account-stats">
                            <div class="stat-card">
                                <div class="stat-icon">📦</div>
                                <div class="stat-value"><?= number_format($stats['orders_count']) ?></div>
                                <div class="stat-label">کل سفارش‌ها</div>
                            </div>
                            <div class="stat-card stat-pending">
                                <div class="stat-icon">⏳</div>
                                <div class="stat-value"><?= number_format($stats['pending_orders']) ?></div>
                                <div class="stat-label">در انتظار</div>
                            </div>
                            <div class="stat-card stat-spent">
                                <div class="stat-icon">💰</div>
                                <div class="stat-value">
                                    <?= number_format($stats['total_spent']) ?>
                                    <span>ت</span>
                                </div>
                                <div class="stat-label">مجموع خرید</div>
                            </div>
                        </div>

                        <!-- آخرین سفارش‌ها -->
                        <div class="account-block">
                            <div class="block-head">
                                <h2 class="block-title">آخرین سفارش‌ها</h2>
                                <?php if (count($orders) > 0): ?>
                                    <a href="<?= e(account_url(['tab' => 'orders'])) ?>" class="block-more">
                                        مشاهده همه ←
                                    </a>
                                <?php endif; ?>
                            </div>

                            <?php if (empty($orders)): ?>
                                <div class="block-empty">
                                    <div class="block-empty-icon">📭</div>
                                    <p>هنوز سفارشی ثبت نکرده‌اید</p>
                                    <a href="/products.php" class="block-empty-btn">شروع خرید</a>
                                </div>
                            <?php else: ?>
                                <div class="orders-list-mini">
                                    <?php foreach (array_slice($orders, 0, 5) as $o):
                                        $s = order_status_fa($o['status'] ?? 'pending');
                                    ?>
                                        <div class="order-mini">
                                            <div>
                                                <div class="order-mini-code">
                                                    <code><?= e($o['order_code']) ?></code>
                                                </div>
                                                <div class="order-mini-date">
                                                    <?= e(format_date_fa($o['created_at'] ?? '')) ?>
                                                </div>
                                            </div>
                                            <div class="order-mini-status"
                                                 style="background:<?= $s['bg'] ?>;color:<?= $s['color'] ?>">
                                                <?= e($s['label']) ?>
                                            </div>
                                            <div class="order-mini-total">
                                                <?= number_format((int)$o['total_amount']) ?>
                                                <span>تومان</span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                <?php elseif ($tab === 'orders'): ?>

                    <!-- ═══════ ORDERS ═══════ -->
                    <div class="account-panel">
                        <div class="panel-head">
                            <h1 class="panel-title">سفارش‌های من</h1>
                            <p class="panel-sub"><?= number_format(count($orders)) ?> سفارش</p>
                        </div>

                        <?php if (empty($orders)): ?>
                            <div class="block-empty">
                                <div class="block-empty-icon">📭</div>
                                <p>هنوز سفارشی ثبت نکرده‌اید</p>
                                <a href="/products.php" class="block-empty-btn">شروع خرید</a>
                            </div>
                        <?php else: ?>
                            <div class="orders-full">
                                <?php foreach ($orders as $o):
                                    $s = order_status_fa($o['status'] ?? 'pending');
                                    $items = get_order_items($pdo, (int)$o['id']);
                                ?>
                                    <div class="order-card">
                                        <div class="order-card-head">
                                            <div>
                                                <div class="order-code">
                                                    کد پیگیری: <code><?= e($o['order_code']) ?></code>
                                                </div>
                                                <div class="order-date">
                                                    <?= e(format_date_fa($o['created_at'] ?? '')) ?>
                                                </div>
                                            </div>
                                            <span class="order-status"
                                                  style="background:<?= $s['bg'] ?>;color:<?= $s['color'] ?>">
                                                <?= e($s['label']) ?>
                                            </span>
                                        </div>

                                        <?php if (!empty($items)): ?>
                                            <div class="order-items">
                                                <?php foreach (array_slice($items, 0, 3) as $it): ?>
                                                    <div class="order-item">
                                                        <span class="order-item-title">
                                                            <?= e($it['product_title'] ?? '') ?>
                                                        </span>
                                                        <span class="order-item-qty">
                                                            ×<?= (int)($it['quantity'] ?? 1) ?>
                                                        </span>
                                                        <span class="order-item-price">
                                                            <?= number_format((int)($it['price'] ?? 0) * (int)($it['quantity'] ?? 1)) ?>
                                                            <small>ت</small>
                                                        </span>
                                                    </div>
                                                <?php endforeach; ?>

                                                <?php if (count($items) > 3): ?>
                                                    <div class="order-more-items">
                                                        + <?= count($items) - 3 ?> محصول دیگر
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>

                                        <div class="order-card-foot">
                                            <div class="order-total">
                                                <span>مبلغ کل:</span>
                                                <strong><?= number_format((int)$o['total_amount']) ?></strong>
                                                <small>تومان</small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php elseif ($tab === 'addresses'): ?>

                    <!-- ═══════ ADDRESSES ═══════ -->
                    <div class="account-panel">
                        <div class="panel-head">
                            <div class="panel-head-row">
                                <div>
                                    <h1 class="panel-title">آدرس‌های من</h1>
                                    <p class="panel-sub"><?= number_format(count($addresses)) ?> آدرس ثبت شده</p>
                                </div>
                                <button type="button" class="add-address-btn" id="addAddressBtn">
                                    + افزودن آدرس
                                </button>
                            </div>
                        </div>

                        <?php if (empty($addresses)): ?>
                            <div class="block-empty">
                                <div class="block-empty-icon">📍</div>
                                <p>هنوز آدرسی ثبت نکرده‌اید</p>
                                <button type="button" class="block-empty-btn" id="addAddressBtn2">
                                    + افزودن اولین آدرس
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="addresses-grid">
                                <?php foreach ($addresses as $a): ?>
                                    <div class="address-card <?= (int)$a['is_default'] === 1 ? 'is-default' : '' ?>">
                                        <div class="address-title">
                                            <?= e($a['title'] ?: 'آدرس') ?>
                                            <?php if ((int)$a['is_default'] === 1): ?>
                                                <span class="address-default-badge">پیش‌فرض</span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="address-name">
                                            <?= e($a['full_name']) ?>
                                        </div>

                                        <div class="address-detail">
                                            <?= e($a['province']) ?> — <?= e($a['city']) ?>
                                        </div>

                                        <div class="address-text">
                                            <?= e($a['address']) ?>
                                        </div>

                                        <div class="address-phone" dir="ltr">
                                            <?= e($a['phone']) ?>
                                        </div>

                                        <div class="address-actions">
                                            <button type="button" class="address-action-btn"
                                                    data-edit-address="<?= (int)$a['id'] ?>">
                                                ویرایش
                                            </button>
                                            <button type="button" class="address-action-btn delete"
                                                    data-delete-address="<?= (int)$a['id'] ?>">
                                                حذف
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php elseif ($tab === 'profile'): ?>

                    <!-- ═══════ PROFILE ═══════ -->
                    <div class="account-panel">
                        <div class="panel-head">
                            <h1 class="panel-title">اطلاعات من</h1>
                            <p class="panel-sub">اطلاعات حساب کاربری خود را ویرایش کنید</p>
                        </div>

                        <div class="form-alert" id="profileAlert" style="display:none;"></div>

                        <form id="profileForm" class="account-form">
                            <?= csrf_field() ?>

                            <div class="form-group">
                                <label for="name">نام و نام خانوادگی</label>
                                <input type="text" id="name" name="name"
                                       value="<?= e($user['name'] ?? '') ?>"
                                       placeholder="مثلاً: سارا احمدی">
                            </div>

                            <div class="form-group">
                                <label>شماره موبایل</label>
                                <input type="tel" value="<?= e($user['phone'] ?? '') ?>"
                                       dir="ltr" disabled>
                                <div class="form-hint">شماره موبایل قابل تغییر نیست</div>
                            </div>

                            <div class="form-group">
                                <label for="email">ایمیل <span class="optional">(اختیاری)</span></label>
                                <input type="email" id="email" name="email"
                                       value="<?= e($user['email'] ?? '') ?>"
                                       placeholder="example@gmail.com" dir="ltr">
                            </div>

                            <div class="form-group">
                                <label>تاریخ عضویت</label>
                                <input type="text"
                                       value="<?= e(format_date_fa($user['created_at'] ?? '')) ?>"
                                       disabled>
                            </div>

                            <button type="submit" class="account-save-btn" id="profileSaveBtn">
                                ذخیره تغییرات
                            </button>
                        </form>
                    </div>

                <?php endif; ?>

            </div>
        </div>
    </div>
</div>
</main>

<!-- ═══════ MODAL: آدرس ═══════ -->
<div class="account-modal" id="addressModal">
    <div class="account-modal-overlay" id="addressModalOverlay"></div>
    <div class="account-modal-content">
        <div class="account-modal-head">
            <h2 id="addressModalTitle">افزودن آدرس جدید</h2>
            <button type="button" class="account-modal-close" id="addressModalClose">×</button>
        </div>

        <div class="form-alert" id="addressAlert" style="display:none;"></div>

        <form id="addressForm">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="addrId">
            <input type="hidden" name="action" value="save">

            <div class="form-group">
                <label for="addrTitle">عنوان <span class="optional">(اختیاری)</span></label>
                <input type="text" id="addrTitle" name="title"
                       placeholder="مثلاً: خانه، محل کار">
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="addrFullName">نام گیرنده *</label>
                    <input type="text" id="addrFullName" name="full_name" required>
                </div>
                <div class="form-group">
                    <label for="addrPhone">موبایل گیرنده *</label>
                    <input type="tel" id="addrPhone" name="phone" dir="ltr"
                           placeholder="09..." maxlength="11" required>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="addrProvince">استان *</label>
                    <input type="text" id="addrProvince" name="province" required>
                </div>
                <div class="form-group">
                    <label for="addrCity">شهر *</label>
                    <input type="text" id="addrCity" name="city" required>
                </div>
            </div>

            <div class="form-group">
                <label for="addrAddress">آدرس کامل *</label>
                <textarea id="addrAddress" name="address" rows="3" required
                          placeholder="خیابان، کوچه، پلاک، واحد"></textarea>
            </div>

            <div class="form-group">
                <label for="addrPostal">کد پستی <span class="optional">(اختیاری)</span></label>
                <input type="text" id="addrPostal" name="postal_code"
                       dir="ltr" maxlength="10" inputmode="numeric">
            </div>

            <label class="check-row-inline">
                <input type="checkbox" name="is_default" id="addrDefault" value="1">
                <span>آدرس پیش‌فرض من باشد</span>
            </label>

            <div class="account-modal-actions">
                <button type="submit" class="account-save-btn" id="addressSaveBtn">
                    ذخیره آدرس
                </button>
                <button type="button" class="account-cancel-btn" id="addressCancelBtn">
                    انصراف
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../components/footer.php'; ?>

<script>
window.ACCOUNT_PAGE = {
    csrf: '<?= csrf_token() ?>',
    userId: <?= (int)$user['id'] ?>,
    tab: '<?= e($tab) ?>'
};
</script>

<?php
$jsFiles = ['theme', 'menu', 'account'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/../assets/js/' . $file . '.js';
    if (file_exists($p)) {
        echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
    }
}
?>
</body>
</html>