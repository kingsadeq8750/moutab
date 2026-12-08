<?php
/**
 * admin/order-view.php — جزئیات سفارش
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /admin/orders.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$order = $stmt->fetch();
if (!$order) { header('Location: /admin/orders.php'); exit; }

/* ─────── آیتم‌ها ─────── */
$items = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = :oid");
    $stmt->execute([':oid' => $id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ─────── کاربر ─────── */
$orderUser = null;
if (!empty($order['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT id, name, phone, email FROM users WHERE id = :uid LIMIT 1");
        $stmt->execute([':uid' => (int)$order['user_id']]);
        $orderUser = $stmt->fetch() ?: null;
    } catch (Exception $e) {}
}

function ord_status(string $s): array {
    $map = [
        'pending'    => ['label' => 'در انتظار پرداخت', 'color' => '#f39c12', 'bg' => '#fff5e1'],
        'paid'       => ['label' => 'پرداخت شده',        'color' => '#1a7a3f', 'bg' => '#e8f8ee'],
        'processing' => ['label' => 'در حال آماده‌سازی','color' => '#2980b9', 'bg' => '#e3f0f8'],
        'shipped'    => ['label' => 'ارسال شده',         'color' => '#3498db', 'bg' => '#e3f0fa'],
        'delivered'  => ['label' => 'تحویل داده شده',    'color' => '#16a085', 'bg' => '#d9f2ec'],
        'cancelled'  => ['label' => 'لغو شده',           'color' => '#c0392b', 'bg' => '#fee'],
        'failed'     => ['label' => 'ناموفق',            'color' => '#c0392b', 'bg' => '#fee'],
    ];
    return $map[$s] ?? ['label' => $s, 'color' => '#7a7080', 'bg' => '#f0f0f0'];
}

$pageTitle = 'سفارش ' . ($order['order_code'] ?? '');
$topbarAction = '<a href="/admin/orders.php" class="btn btn-secondary">← بازگشت</a>';
include __DIR__ . '/_header.php';

$st = ord_status($order['status'] ?? 'pending');
?>

<div style="display:grid;grid-template-columns:1fr 340px;gap:20px">

    <!-- ═══════════ ستون چپ: اطلاعات مشتری + آیتم‌ها ═══════════ -->
    <div>
        <!-- اطلاعات مشتری -->
        <div class="card">
            <h2 class="card-title">اطلاعات مشتری</h2>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                <div>
                    <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:4px">نام</div>
                    <div style="font-weight:700"><?= htmlspecialchars($order['customer_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div>
                    <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:4px">موبایل</div>
                    <div style="font-weight:700;direction:ltr"><?= htmlspecialchars($order['customer_phone'] ?? '-', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div>
                    <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:4px">ایمیل</div>
                    <div style="font-weight:600;direction:ltr;font-size:.86rem"><?= htmlspecialchars($order['customer_email'] ?? '-', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div>
                    <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:4px">حساب کاربری</div>
                    <div>
                        <?php if ($orderUser): ?>
                            <a href="/admin/user-view.php?id=<?= (int)$orderUser['id'] ?>" style="color:var(--ad-brand);font-weight:700;font-size:.86rem">
                                <?= htmlspecialchars($orderUser['name'] ?: $orderUser['phone'], ENT_QUOTES, 'UTF-8') ?> ←
                            </a>
                        <?php else: ?>
                            <span style="color:var(--ad-muted);font-size:.86rem">مهمان</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--ad-border)">
                <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:6px">آدرس تحویل</div>
                <div style="line-height:1.9;font-size:.88rem">
                    <?= nl2br(htmlspecialchars($order['customer_address'] ?? '-', ENT_QUOTES, 'UTF-8')) ?>
                </div>
            </div>
        </div>

        <!-- آیتم‌ها -->
        <div class="card">
            <h2 class="card-title">اقلام سفارش (<?= count($items) ?>)</h2>

            <?php if (empty($items)): ?>
                <div class="admin-empty" style="border:none;padding:30px">
                    <p>هیچ آیتمی در این سفارش ثبت نشده است.</p>
                </div>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>نام محصول</th>
                                <th>قیمت واحد</th>
                                <th>تعداد</th>
                                <th>جمع</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                                $subtotal = 0;
                                foreach ($items as $it):
                                    $title = $it['product_title'] ?? ($it['title'] ?? 'محصول');
                                    $price = (int)($it['price'] ?? 0);
                                    $qty   = (int)($it['quantity'] ?? 1);
                                    $line  = $price * $qty;
                                    $subtotal += $line;
                            ?>
                                <tr>
                                    <td style="font-weight:600"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= number_format($price) ?> <span style="color:var(--ad-muted);font-size:.7rem">ت</span></td>
                                    <td><span style="background:#f0f0f4;padding:2px 10px 3px;border-radius:999px;font-weight:700;font-size:.76rem"><?= $qty ?></span></td>
                                    <td style="font-weight:800;color:var(--ad-brand);font-feature-settings:'ss02'">
                                        <?= number_format($line) ?> <span style="font-size:.7rem;font-weight:500;color:var(--ad-muted)">ت</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="display:flex;justify-content:flex-end;margin-top:18px;padding-top:14px;border-top:1px solid var(--ad-border)">
                    <div style="display:flex;gap:14px;align-items:baseline">
                        <span style="font-size:.88rem;color:var(--ad-muted)">مبلغ کل:</span>
                        <strong style="font-size:1.3rem;font-weight:900;color:var(--ad-brand);font-feature-settings:'ss02'">
                            <?= number_format((int)($order['total_amount'] ?? $subtotal)) ?>
                        </strong>
                        <span style="color:var(--ad-muted);font-size:.78rem">تومان</span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ═══════════ ستون راست: خلاصه ═══════════ -->
    <div>
        <div class="card">
            <h2 class="card-title">خلاصه سفارش</h2>

            <div style="display:flex;flex-direction:column;gap:14px">
                <div>
                    <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:4px">کد سفارش</div>
                    <code style="font-family:monospace;direction:ltr;color:var(--ad-brand);font-weight:800;font-size:.86rem;background:#faf5f8;padding:4px 10px;border-radius:6px;display:inline-block">
                        <?= htmlspecialchars($order['order_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </code>
                </div>

                <div>
                    <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:4px">وضعیت</div>
                    <span class="badge-status" style="background:<?= $st['bg'] ?>;color:<?= $st['color'] ?>;font-size:.82rem;padding:5px 14px 6px">
                        <?= htmlspecialchars($st['label'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <div>
                    <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:4px">تاریخ ثبت</div>
                    <div style="font-weight:600"><?= htmlspecialchars(date('Y/m/d H:i', strtotime($order['created_at'] ?? 'now')), ENT_QUOTES, 'UTF-8') ?></div>
                </div>

                <div style="padding-top:14px;border-top:1px solid var(--ad-border)">
                    <form method="post">
                        <?= admin_csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">

                        <label style="display:block;font-size:.78rem;color:var(--ad-muted);margin-bottom:6px">تغییر وضعیت</label>
                        <select name="new_status" style="width:100%;height:42px;padding:0 12px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;background:#fff;margin-bottom:10px">
                            <option value="pending"    <?= $order['status'] === 'pending'    ? 'selected' : '' ?>>در انتظار پرداخت</option>
                            <option value="paid"       <?= $order['status'] === 'paid'       ? 'selected' : '' ?>>پرداخت شده</option>
                            <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>در حال آماده‌سازی</option>
                            <option value="shipped"    <?= $order['status'] === 'shipped'    ? 'selected' : '' ?>>ارسال شده</option>
                            <option value="delivered"  <?= $order['status'] === 'delivered'  ? 'selected' : '' ?>>تحویل داده شده</option>
                            <option value="cancelled"  <?= $order['status'] === 'cancelled'  ? 'selected' : '' ?>>لغو شده</option>
                        </select>

                        <button type="submit" class="btn btn-primary" style="width:100%">ذخیره وضعیت</button>
                    </form>
                </div>

                <?php if (!empty($order['customer_phone'])): ?>
                    <a href="tel:<?= htmlspecialchars($order['customer_phone'], ENT_QUOTES, 'UTF-8') ?>"
                       class="btn btn-secondary" style="width:100%">📞 تماس با مشتری</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/_footer.php'; ?>