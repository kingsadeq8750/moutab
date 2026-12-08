<?php
/**
 * admin/orders.php — لیست سفارش‌ها
 * مسیر: public_html/admin/orders.php
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

/* ═══════ فیلترها ═══════ */
$search  = trim($_GET['q'] ?? '');
$status  = $_GET['status'] ?? '';
$sort    = $_GET['sort'] ?? 'newest';
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

/* ═══════ ساخت Query ═══════ */
$where  = ["1=1"];
$params = [];

if ($search !== '') {
    $where[] = "(o.order_code LIKE :q OR o.customer_name LIKE :q2 OR o.customer_phone LIKE :q3)";
    $params[':q']  = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}

if ($status !== '' && in_array($status, ['pending','paid','processing','shipped','delivered','cancelled','failed'], true)) {
    $where[] = "o.status = :st";
    $params[':st'] = $status;
}

$orderBy = 'o.id DESC';
if ($sort === 'oldest')  $orderBy = 'o.id ASC';
if ($sort === 'high')    $orderBy = 'o.total_amount DESC';
if ($sort === 'low')     $orderBy = 'o.total_amount ASC';

$whereSql = implode(' AND ', $where);

/* ═══════ شمارش ═══════ */
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM orders o WHERE $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

/* ═══════ لیست ═══════ */
$orders = [];
try {
    $stmt = $pdo->prepare("
        SELECT o.id, o.order_code, o.customer_name, o.customer_phone,
               o.customer_email, o.total_amount, o.status, o.created_at,
               (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS items_count
        FROM orders o
        WHERE $whereSql
        ORDER BY $orderBy
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    $orders = [];
}

/* ═══════ آمار کلی (فیلترنشده) ═══════ */
$stats = [
    'total'     => 0,
    'pending'   => 0,
    'revenue'   => 0,
    'today'     => 0,
];
try {
    $stats['total']   = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $stats['pending'] = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
    $stats['revenue'] = (int)$pdo->query("
        SELECT COALESCE(SUM(total_amount), 0) FROM orders
        WHERE status IN ('paid','processing','shipped','delivered')
    ")->fetchColumn();
    $stats['today'] = (int)$pdo->query("
        SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()
    ")->fetchColumn();
} catch (Exception $e) {}

/* ═══════ Helper: URL با پارامترها ═══════ */
function ord_url(array $override = []) {
    $params = array_merge($_GET, $override);
    $params = array_filter($params, function ($v) {
        return $v !== '' && $v !== null && $v !== 0 && $v !== '0';
    });
    return '/admin/orders.php' . ($params ? '?' . http_build_query($params) : '');
}

/* ═══════ Helper: وضعیت ═══════ */
function ord_status(string $s): array {
    $map = [
        'pending'    => ['label' => 'در انتظار',       'color' => '#f39c12', 'bg' => '#fff5e1'],
        'paid'       => ['label' => 'پرداخت شده',      'color' => '#1a7a3f', 'bg' => '#e8f8ee'],
        'processing' => ['label' => 'آماده‌سازی',      'color' => '#2980b9', 'bg' => '#e3f0f8'],
        'shipped'    => ['label' => 'ارسال شده',       'color' => '#3498db', 'bg' => '#e3f0fa'],
        'delivered'  => ['label' => 'تحویل شده',       'color' => '#16a085', 'bg' => '#d9f2ec'],
        'cancelled'  => ['label' => 'لغو شده',         'color' => '#c0392b', 'bg' => '#fee'],
        'failed'     => ['label' => 'ناموفق',          'color' => '#c0392b', 'bg' => '#fee'],
    ];
    return $map[$s] ?? ['label' => $s, 'color' => '#7a7080', 'bg' => '#f0f0f0'];
}

$pageTitle = 'مدیریت سفارش‌ها';
include __DIR__ . '/_header.php';
?>

<!-- ═══════════════════════════════════════════════
     STATS
═══════════════════════════════════════════════ -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px">
    <div class="stat-box">
        <div class="icon">🛒</div>
        <div class="value"><?= number_format($stats['total']) ?></div>
        <div class="label">کل سفارش‌ها</div>
    </div>

    <div class="stat-box pending">
        <div class="icon">⏳</div>
        <div class="value"><?= number_format($stats['pending']) ?></div>
        <div class="label">در انتظار پرداخت</div>
    </div>

    <div class="stat-box info">
        <div class="icon">📅</div>
        <div class="value"><?= number_format($stats['today']) ?></div>
        <div class="label">سفارش امروز</div>
    </div>

    <div class="stat-box spent">
        <div class="icon">💰</div>
        <div class="value" style="font-size:1.15rem">
            <?= number_format($stats['revenue']) ?>
        </div>
        <div class="label">درآمد کل (تومان)</div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════
     فیلترها
═══════════════════════════════════════════════ -->
<form method="get" class="card" style="padding:16px">
    <div style="display:grid;grid-template-columns:1fr auto auto auto;gap:10px;align-items:center">
        <input type="text" name="q"
               placeholder="جستجو در کد سفارش، نام یا موبایل..."
               value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
               style="height:42px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;outline:none">

        <select name="status" style="height:42px;padding:0 12px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;background:#fff">
            <option value="">همه وضعیت‌ها</option>
            <option value="pending"    <?= $status === 'pending'    ? 'selected' : '' ?>>در انتظار پرداخت</option>
            <option value="paid"       <?= $status === 'paid'       ? 'selected' : '' ?>>پرداخت شده</option>
            <option value="processing" <?= $status === 'processing' ? 'selected' : '' ?>>در حال آماده‌سازی</option>
            <option value="shipped"    <?= $status === 'shipped'    ? 'selected' : '' ?>>ارسال شده</option>
            <option value="delivered"  <?= $status === 'delivered'  ? 'selected' : '' ?>>تحویل داده شده</option>
            <option value="cancelled"  <?= $status === 'cancelled'  ? 'selected' : '' ?>>لغو شده</option>
        </select>

        <select name="sort" style="height:42px;padding:0 12px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;background:#fff">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>جدیدترین</option>
            <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>قدیمی‌ترین</option>
            <option value="high"   <?= $sort === 'high'   ? 'selected' : '' ?>>بیشترین مبلغ</option>
            <option value="low"    <?= $sort === 'low'    ? 'selected' : '' ?>>کمترین مبلغ</option>
        </select>

        <button type="submit" class="btn btn-primary" style="height:42px">اعمال</button>
    </div>

    <?php if ($search !== '' || $status !== '' || $sort !== 'newest'): ?>
        <div style="margin-top:10px">
            <a href="/admin/orders.php" style="font-size:.8rem;color:var(--ad-muted)">
                ✕ حذف فیلترها
            </a>
        </div>
    <?php endif; ?>
</form>

<!-- ═══════════════════════════════════════════════
     جدول
═══════════════════════════════════════════════ -->
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:16px;flex-wrap:wrap;gap:10px">
        <h2 class="card-title" style="margin:0;padding:0;border:none">
            <?= number_format($total) ?> سفارش
        </h2>
        <span style="font-size:.8rem;color:var(--ad-muted)">
            صفحه <?= $page ?> از <?= $pages ?>
        </span>
    </div>

    <?php if (empty($orders)): ?>
        <div class="admin-empty" style="border:none;padding:40px">
            <div class="icon">📭</div>
            <p>سفارشی یافت نشد.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width:60px">#</th>
                        <th>کد سفارش</th>
                        <th>مشتری</th>
                        <th>اقلام</th>
                        <th>مبلغ</th>
                        <th>وضعیت</th>
                        <th>تاریخ</th>
                        <th style="width:120px">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o):
                        $st = ord_status($o['status'] ?? 'pending');
                    ?>
                        <tr>
                            <td style="color:var(--ad-muted)"><?= (int)$o['id'] ?></td>

                            <td>
                                <code style="font-family:ui-monospace,monospace;direction:ltr;color:var(--ad-brand);font-weight:800;font-size:.76rem;background:#faf5f8;padding:3px 8px;border-radius:6px;display:inline-block">
                                    <?= htmlspecialchars($o['order_code'], ENT_QUOTES, 'UTF-8') ?>
                                </code>
                            </td>

                            <td>
                                <div style="font-weight:700">
                                    <?= htmlspecialchars($o['customer_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div style="font-size:.74rem;color:var(--ad-muted);direction:ltr">
                                    <?= htmlspecialchars($o['customer_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </td>

                            <td>
                                <span style="background:#f0f0f4;padding:3px 10px 4px;border-radius:999px;font-weight:700;font-size:.76rem;font-feature-settings:'ss02'">
                                    <?= (int)$o['items_count'] ?> قلم
                                </span>
                            </td>

                            <td style="font-weight:800;font-feature-settings:'ss02'">
                                <?= number_format((int)$o['total_amount']) ?>
                                <span style="font-size:.68rem;color:var(--ad-muted);font-weight:500">ت</span>
                            </td>

                            <td>
                                <span class="badge-status"
                                      style="background:<?= $st['bg'] ?>;color:<?= $st['color'] ?>">
                                    <?= htmlspecialchars($st['label'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>

                            <td style="font-size:.76rem;color:var(--ad-muted);white-space:nowrap">
                                <?= htmlspecialchars(date('Y/m/d', strtotime($o['created_at'] ?? 'now')), ENT_QUOTES, 'UTF-8') ?>
                                <br>
                                <span style="font-size:.68rem">
                                    <?= htmlspecialchars(date('H:i', strtotime($o['created_at'] ?? 'now')), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>

                            <td>
                                <div style="display:flex;gap:6px">
                                    <a href="/admin/order-view.php?id=<?= (int)$o['id'] ?>"
                                       class="btn btn-secondary btn-sm" title="مشاهده جزئیات">
                                        👁 مشاهده
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- ═══════ صفحه‌بندی ═══════ -->
        <?php if ($pages > 1): ?>
            <nav style="display:flex;justify-content:center;gap:6px;margin-top:20px;flex-wrap:wrap">
                <?php if ($page > 1): ?>
                    <a href="<?= htmlspecialchars(ord_url(['page' => $page - 1]), ENT_QUOTES, 'UTF-8') ?>"
                       class="btn btn-secondary btn-sm">‹ قبلی</a>
                <?php endif; ?>

                <?php
                    $start = max(1, $page - 2);
                    $end   = min($pages, $page + 2);

                    if ($start > 1) {
                        echo '<a class="btn btn-secondary btn-sm" href="' . htmlspecialchars(ord_url(['page' => 1])) . '">1</a>';
                        if ($start > 2) echo '<span style="padding:0 4px;color:var(--ad-muted)">…</span>';
                    }

                    for ($i = $start; $i <= $end; $i++) {
                        $active = $i === $page;
                        $style  = $active ? 'background:var(--ad-brand);color:#fff;border-color:var(--ad-brand)' : '';
                        echo '<a class="btn btn-secondary btn-sm" style="' . $style . '" href="' .
                             htmlspecialchars(ord_url(['page' => $i])) . '">' . $i . '</a>';
                    }

                    if ($end < $pages) {
                        if ($end < $pages - 1) echo '<span style="padding:0 4px;color:var(--ad-muted)">…</span>';
                        echo '<a class="btn btn-secondary btn-sm" href="' . htmlspecialchars(ord_url(['page' => $pages])) . '">' . $pages . '</a>';
                    }
                ?>

                <?php if ($page < $pages): ?>
                    <a href="<?= htmlspecialchars(ord_url(['page' => $page + 1]), ENT_QUOTES, 'UTF-8') ?>"
                       class="btn btn-secondary btn-sm">بعدی ›</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>