<?php
/**
 * admin/index.php — داشبورد
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

/* ─────── آمار ─────── */
function safe_count(PDO $pdo, string $sql, array $params = []): int {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) { return 0; }
}

$stats = [
    'products'   => safe_count($pdo, "SELECT COUNT(*) FROM products"),
    'categories' => safe_count($pdo, "SELECT COUNT(*) FROM categories"),
    'orders'     => safe_count($pdo, "SELECT COUNT(*) FROM orders"),
    'pending'    => safe_count($pdo, "SELECT COUNT(*) FROM orders WHERE status = 'pending'"),
    'users'      => safe_count($pdo, "SELECT COUNT(*) FROM users"),
    'revenue'    => safe_count($pdo, "SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status IN ('paid','processing','shipped','delivered')"),
];

/* ─────── آخرین سفارش‌ها ─────── */
$recentOrders = [];
try {
    $stmt = $pdo->query("
        SELECT id, order_code, customer_name, customer_phone, total_amount, status, created_at
        FROM orders ORDER BY created_at DESC LIMIT 6
    ");
    $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ─────── آخرین محصولات ─────── */
$recentProducts = [];
try {
    $stmt = $pdo->query("
        SELECT id, title, price, sale_price, image, status
        FROM products ORDER BY id DESC LIMIT 5
    ");
    $recentProducts = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ─────── helper ─────── */
function ad_order_status(string $status): array {
    $map = [
        'pending'    => ['label' => 'در انتظار', 'color' => '#f39c12', 'bg' => '#fff5e1'],
        'paid'       => ['label' => 'پرداخت شده', 'color' => '#1a7a3f', 'bg' => '#e8f8ee'],
        'processing' => ['label' => 'آماده‌سازی', 'color' => '#2980b9', 'bg' => '#e3f0f8'],
        'shipped'    => ['label' => 'ارسال شده', 'color' => '#3498db', 'bg' => '#e3f0fa'],
        'delivered'  => ['label' => 'تحویل شده', 'color' => '#16a085', 'bg' => '#d9f2ec'],
        'cancelled'  => ['label' => 'لغو شده', 'color' => '#c0392b', 'bg' => '#fee'],
    ];
    return $map[$status] ?? ['label' => $status, 'color' => '#7a7080', 'bg' => '#f0f0f0'];
}

$pageTitle = 'داشبورد';
$topbarAction = '<a href="/admin/product-add.php" class="btn btn-primary">+ محصول جدید</a>';

include __DIR__ . '/_header.php';
?>

<!-- ═══════════ STATS ═══════════ -->
<div class="stats-grid">
    <div class="stat-box">
        <div class="icon">📦</div>
        <div class="value"><?= number_format($stats['products']) ?></div>
        <div class="label">محصول فعال</div>
    </div>

    <div class="stat-box info">
        <div class="icon">📂</div>
        <div class="value"><?= number_format($stats['categories']) ?></div>
        <div class="label">دسته‌بندی</div>
    </div>

    <div class="stat-box pending">
        <div class="icon">⏳</div>
        <div class="value"><?= number_format($stats['pending']) ?></div>
        <div class="label">در انتظار پرداخت</div>
    </div>

    <div class="stat-box spent">
        <div class="icon">💰</div>
        <div class="value" style="font-size:1.3rem">
            <?= number_format($stats['revenue']) ?>
        </div>
        <div class="label">درآمد کل (تومان)</div>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-box">
        <div class="icon">🛒</div>
        <div class="value"><?= number_format($stats['orders']) ?></div>
        <div class="label">کل سفارش‌ها</div>
    </div>

    <div class="stat-box info">
        <div class="icon">👥</div>
        <div class="value"><?= number_format($stats['users']) ?></div>
        <div class="label">کاربران ثبت‌نام‌شده</div>
    </div>
</div>

<!-- ═══════════ آخرین سفارش‌ها ═══════════ -->
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--ad-border)">
        <h2 class="card-title" style="margin:0;padding:0;border:none">آخرین سفارش‌ها</h2>
        <a href="/admin/orders.php" style="font-size:.82rem;color:var(--ad-brand);font-weight:700">مشاهده همه ←</a>
    </div>

    <?php if (empty($recentOrders)): ?>
        <div class="admin-empty" style="border:none;padding:30px">
            <div class="icon">📭</div>
            <p>هنوز سفارشی ثبت نشده است.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>کد سفارش</th>
                        <th>مشتری</th>
                        <th>مبلغ</th>
                        <th>وضعیت</th>
                        <th>تاریخ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $o):
                        $s = ad_order_status($o['status']);
                    ?>
                        <tr>
                            <td><code style="font-family:monospace;direction:ltr;color:#b32a65;font-weight:700"><?= htmlspecialchars($o['order_code'], ENT_QUOTES, 'UTF-8') ?></code></td>
                            <td>
                                <div style="font-weight:700"><?= htmlspecialchars($o['customer_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?></div>
                                <div style="font-size:.75rem;color:#7a7080;direction:ltr"><?= htmlspecialchars($o['customer_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td style="font-weight:800"><?= number_format((int)$o['total_amount']) ?> <span style="color:#7a7080;font-size:.72rem">ت</span></td>
                            <td><span class="badge-status" style="background:<?= $s['bg'] ?>;color:<?= $s['color'] ?>"><?= htmlspecialchars($s['label'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td style="font-size:.78rem;color:#7a7080"><?= htmlspecialchars(date('Y/m/d H:i', strtotime($o['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- ═══════════ آخرین محصولات ═══════════ -->
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--ad-border)">
        <h2 class="card-title" style="margin:0;padding:0;border:none">آخرین محصولات</h2>
        <a href="/admin/products.php" style="font-size:.82rem;color:var(--ad-brand);font-weight:700">مشاهده همه ←</a>
    </div>

    <?php if (empty($recentProducts)): ?>
        <div class="admin-empty" style="border:none;padding:30px">
            <div class="icon">📦</div>
            <p>هنوز محصولی اضافه نشده است.</p>
            <a href="/admin/product-add.php" class="btn btn-primary">+ افزودن محصول</a>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width:70px">تصویر</th>
                        <th>نام محصول</th>
                        <th>قیمت</th>
                        <th>وضعیت</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentProducts as $p):
                        $img = !empty($p['image']) && file_exists(__DIR__ . '/../' . $p['image']);
                        $hasSale = !empty($p['sale_price']) && (int)$p['sale_price'] < (int)$p['price'];
                    ?>
                        <tr>
                            <td>
                                <?php if ($img): ?>
                                    <img class="thumb" src="/<?= htmlspecialchars(ltrim($p['image'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="">
                                <?php else: ?>
                                    <div class="no-img">—</div>
                                <?php endif; ?>
                            </td>
                            <td style="font-weight:700"><?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($hasSale): ?>
                                    <strong style="color:var(--ad-brand)"><?= number_format((int)$p['sale_price']) ?></strong>
                                    <del style="color:#999;font-size:.72rem"><?= number_format((int)$p['price']) ?></del>
                                <?php else: ?>
                                    <?= number_format((int)$p['price']) ?>
                                <?php endif; ?>
                                <span style="color:#7a7080;font-size:.72rem">ت</span>
                            </td>
                            <td>
                                <span class="badge-status <?= (int)$p['status'] === 1 ? 'on' : 'off' ?>">
                                    <?= (int)$p['status'] === 1 ? 'فعال' : 'غیرفعال' ?>
                                </span>
                            </td>
                            <td>
                                <a href="/admin/product-edit.php?id=<?= (int)$p['id'] ?>" class="btn btn-secondary btn-sm">ویرایش</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>