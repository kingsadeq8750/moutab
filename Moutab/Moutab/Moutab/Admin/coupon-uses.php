<?php
/**
 * admin/coupon-uses.php — تاریخچه استفاده از کد تخفیف
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /admin/coupons.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$coupon = $stmt->fetch();
if (!$coupon) { header('Location: /admin/coupons.php'); exit; }

/* ─── لیست استفاده‌ها ─── */
$uses = [];
try {
    $stmt = $pdo->prepare("
        SELECT cu.*,
               u.name AS user_name, u.phone AS user_phone,
               o.order_code, o.total_amount, o.coupon_discount, o.created_at AS order_date
        FROM coupon_uses cu
        LEFT JOIN users u ON u.id = cu.user_id
        LEFT JOIN orders o ON o.id = cu.order_id
        WHERE cu.coupon_id = :cid
        ORDER BY cu.used_at DESC
        LIMIT 200
    ");
    $stmt->execute([':cid' => $id]);
    $uses = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ─── آمار ─── */
$totalUses    = count($uses);
$totalDiscount = 0;
foreach ($uses as $u) {
    $totalDiscount += (int)($u['coupon_discount'] ?? 0);
}

$pageTitle = 'تاریخچه استفاده — ' . $coupon['code'];
$topbarAction = '<a href="/admin/coupons.php" class="btn btn-secondary">← بازگشت</a>';
include __DIR__ . '/_header.php';
?>

<!-- ═══════ INFO ═══════ -->
<div class="card">
    <h2 class="card-title" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
        <span>کد تخفیف:</span>
        <code style="font-family:ui-monospace,monospace;direction:ltr;color:var(--ad-brand);font-weight:800;background:#faf5f8;padding:6px 14px;border-radius:8px;font-size:1rem;letter-spacing:1px">
            <?= htmlspecialchars($coupon['code'], ENT_QUOTES, 'UTF-8') ?>
        </code>
    </h2>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin-top:16px">
        <div style="padding:14px;background:#fafafa;border-radius:10px">
            <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:4px">نوع تخفیف</div>
            <div style="font-weight:800;font-size:.92rem">
                <?= $coupon['type'] === 'percent'
                    ? '٪' . (int)$coupon['value']
                    : number_format((int)$coupon['value']) . ' تومان' ?>
            </div>
        </div>

        <div style="padding:14px;background:#fafafa;border-radius:10px">
            <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:4px">تعداد استفاده</div>
            <div style="font-weight:800;font-size:.92rem;font-feature-settings:'ss02'">
                <?= number_format($totalUses) ?>
                <?php if ((int)$coupon['usage_limit'] > 0): ?>
                    <span style="color:var(--ad-muted);font-size:.75rem;font-weight:500">
                        / <?= number_format((int)$coupon['usage_limit']) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <div style="padding:14px;background:#f0fdf5;border-radius:10px">
            <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:4px">مجموع تخفیف داده شده</div>
            <div style="font-weight:800;font-size:.92rem;color:#1a7a3f;font-feature-settings:'ss02'">
                <?= number_format($totalDiscount) ?>
                <span style="font-size:.7rem">تومان</span>
            </div>
        </div>

        <div style="padding:14px;background:#fafafa;border-radius:10px">
            <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:4px">وضعیت</div>
            <div>
                <?php if ((int)$coupon['is_active'] === 1): ?>
                    <span class="badge-status on">فعال</span>
                <?php else: ?>
                    <span class="badge-status off">غیرفعال</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ═══════ USES ═══════ -->
<div class="card">
    <h2 class="card-title">تاریخچه استفاده (<?= count($uses) ?>)</h2>

    <?php if (empty($uses)): ?>
        <div class="admin-empty" style="border:none;padding:40px">
            <div class="icon">📊</div>
            <p>هنوز از این کد استفاده نشده است.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>کاربر</th>
                        <th>کد سفارش</th>
                        <th>مبلغ سفارش</th>
                        <th>تخفیف داده شده</th>
                        <th>تاریخ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($uses as $i => $u): ?>
                        <tr>
                            <td style="color:var(--ad-muted)"><?= $i + 1 ?></td>

                            <td>
                                <?php if (!empty($u['user_name']) || !empty($u['user_phone'])): ?>
                                    <div style="font-weight:700">
                                        <?= htmlspecialchars($u['user_name'] ?: 'بدون نام', ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <div style="font-size:.74rem;color:var(--ad-muted);direction:ltr">
                                        <?= htmlspecialchars($u['user_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php else: ?>
                                    <div style="font-weight:700">
                                        <?= htmlspecialchars($u['phone'] ?: 'مهمان', ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <div style="font-size:.72rem;color:var(--ad-muted)">خرید مهمان</div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if (!empty($u['order_code'])): ?>
                                    <a href="/admin/order-view.php?id=<?= (int)($u['order_id'] ?? 0) ?>"
                                       style="color:var(--ad-brand);font-weight:700;text-decoration:none;font-family:ui-monospace,monospace;direction:ltr;font-size:.78rem">
                                        <?= htmlspecialchars($u['order_code'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                <?php else: ?>
                                    <span style="color:var(--ad-muted)">—</span>
                                <?php endif; ?>
                            </td>

                            <td style="font-weight:700;font-feature-settings:'ss02'">
                                <?php if (!empty($u['total_amount'])): ?>
                                    <?= number_format((int)$u['total_amount']) ?>
                                    <span style="font-size:.7rem;color:var(--ad-muted)">ت</span>
                                <?php else: ?>—<?php endif; ?>
                            </td>

                            <td style="font-weight:800;color:#1a7a3f;font-feature-settings:'ss02'">
                                <?php if (!empty($u['coupon_discount'])): ?>
                                    −<?= number_format((int)$u['coupon_discount']) ?>
                                    <span style="font-size:.7rem;font-weight:500">ت</span>
                                <?php else: ?>—<?php endif; ?>
                            </td>

                            <td style="font-size:.78rem;color:var(--ad-muted);white-space:nowrap">
                                <?= htmlspecialchars(date('Y/m/d H:i', strtotime($u['used_at'] ?? 'now')), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>