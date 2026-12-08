<?php
/**
 * admin/user-view.php
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /admin/users.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$user = $stmt->fetch();
if (!$user) { header('Location: /admin/users.php'); exit; }

/* ─── تغییر وضعیت ─── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_verify()) {
    if (isset($_POST['toggle_active'])) {
        $new = (int)($user['is_active'] ?? 1) === 1 ? 0 : 1;
        $pdo->prepare("UPDATE users SET is_active = :s WHERE id = :id")
            ->execute([':s' => $new, ':id' => $id]);
        admin_flash('وضعیت کاربر به‌روزرسانی شد.', 'success');
        header('Location: /admin/user-view.php?id=' . $id);
        exit;
    }
}

/* ─── سفارشات کاربر ─── */
$orders = [];
try {
    $stmt = $pdo->prepare("
        SELECT id, order_code, total_amount, status, created_at
        FROM orders
        WHERE user_id = :uid
        ORDER BY created_at DESC
        LIMIT 20
    ");
    $stmt->execute([':uid' => $id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ─── آمار ─── */
$totalSpent = 0;
foreach ($orders as $o) {
    if (in_array($o['status'], ['paid','processing','shipped','delivered'], true)) {
        $totalSpent += (int)$o['total_amount'];
    }
}

function ord_status(string $s): array {
    $map = [
        'pending'    => ['label' => 'در انتظار', 'color' => '#f39c12', 'bg' => '#fff5e1'],
        'paid'       => ['label' => 'پرداخت شده', 'color' => '#1a7a3f', 'bg' => '#e8f8ee'],
        'processing' => ['label' => 'آماده‌سازی', 'color' => '#2980b9', 'bg' => '#e3f0f8'],
        'shipped'    => ['label' => 'ارسال شده', 'color' => '#3498db', 'bg' => '#e3f0fa'],
        'delivered'  => ['label' => 'تحویل شده', 'color' => '#16a085', 'bg' => '#d9f2ec'],
        'cancelled'  => ['label' => 'لغو شده', 'color' => '#c0392b', 'bg' => '#fee'],
    ];
    return $map[$s] ?? ['label' => $s, 'color' => '#7a7080', 'bg' => '#f0f0f0'];
}

$pageTitle = 'کاربر: ' . ($user['name'] ?: $user['phone']);
$topbarAction = '<a href="/admin/users.php" class="btn btn-secondary">← بازگشت</a>';
include __DIR__ . '/_header.php';
?>

<div style="display:grid;grid-template-columns:340px 1fr;gap:20px">

    <!-- ═══════════ ستون چپ: اطلاعات کاربر ═══════════ -->
    <div>
        <div class="card" style="text-align:center">
            <div style="width:80px;height:80px;background:var(--ad-brand);color:#fff;border-radius:50%;display:grid;place-items:center;margin:0 auto 16px;font-size:2rem;font-weight:900">
                <?= htmlspecialchars(mb_substr(trim($user['name'] ?: $user['phone']), 0, 1, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
            </div>

            <h2 style="margin:0 0 6px;font-size:1.15rem;font-weight:800">
                <?= htmlspecialchars($user['name'] ?: 'بدون نام', ENT_QUOTES, 'UTF-8') ?>
            </h2>

            <div style="font-size:.86rem;color:var(--ad-muted);direction:ltr;margin-bottom:16px">
                <?= htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </div>

            <div style="display:flex;justify-content:center;gap:8px;margin-bottom:16px">
                <span class="badge-status <?= (int)($user['is_active'] ?? 1) === 1 ? 'on' : 'off' ?>">
                    <?= (int)($user['is_active'] ?? 1) === 1 ? 'فعال' : 'غیرفعال' ?>
                </span>
                <?php if (($user['role'] ?? 'customer') === 'admin'): ?>
                    <span class="badge-status" style="background:#e3f0f8;color:#2980b9">مدیر</span>
                <?php endif; ?>
            </div>

            <form method="post" style="margin-top:16px">
                <?= admin_csrf_field() ?>
                <button type="submit" name="toggle_active" value="1"
                        class="btn <?= (int)($user['is_active'] ?? 1) === 1 ? 'btn-danger' : 'btn-primary' ?>"
                        style="width:100%">
                    <?= (int)($user['is_active'] ?? 1) === 1 ? 'غیرفعال کردن' : 'فعال کردن' ?>
                </button>
            </form>
        </div>

        <div class="card">
            <h3 class="card-title">آمار</h3>

            <div style="display:flex;flex-direction:column;gap:12px">
                <div style="display:flex;justify-content:space-between">
                    <span style="color:var(--ad-muted);font-size:.86rem">تعداد سفارش‌ها</span>
                    <strong><?= count($orders) ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between">
                    <span style="color:var(--ad-muted);font-size:.86rem">مجموع خرید</span>
                    <strong style="color:var(--ad-brand);font-feature-settings:'ss02'">
                        <?= number_format($totalSpent) ?>
                        <span style="font-size:.68rem;color:var(--ad-muted);font-weight:500">ت</span>
                    </strong>
                </div>
                <div style="display:flex;justify-content:space-between">
                    <span style="color:var(--ad-muted);font-size:.86rem">تاریخ عضویت</span>
                    <strong style="font-size:.82rem"><?= htmlspecialchars(date('Y/m/d', strtotime($user['created_at'] ?? 'now')), ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
            </div>
        </div>

        <div class="card">
            <h3 class="card-title">اطلاعات تماس</h3>

            <div style="display:flex;flex-direction:column;gap:12px">
                <div>
                    <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:4px">ایمیل</div>
                    <div style="direction:ltr;font-size:.86rem"><?= htmlspecialchars($user['email'] ?: '—', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div>
                    <div style="font-size:.72rem;color:var(--ad-muted);margin-bottom:4px">موبایل</div>
                    <div style="direction:ltr;font-size:.86rem"><?= htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════ ستون راست: سفارشات ═══════════ -->
    <div>
        <div class="card">
            <h2 class="card-title">سفارش‌های کاربر (<?= count($orders) ?>)</h2>

            <?php if (empty($orders)): ?>
                <div class="admin-empty" style="border:none;padding:40px">
                    <div class="icon">📦</div>
                    <p>این کاربر هنوز سفارشی ثبت نکرده است.</p>
                </div>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>کد سفارش</th>
                                <th>مبلغ</th>
                                <th>وضعیت</th>
                                <th>تاریخ</th>
                                <th style="width:100px">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o):
                                $s = ord_status($o['status'] ?? 'pending');
                            ?>
                                <tr>
                                    <td>
                                        <code style="font-family:monospace;direction:ltr;color:var(--ad-brand);font-weight:700;font-size:.76rem">
                                            <?= htmlspecialchars($o['order_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </code>
                                    </td>
                                    <td style="font-weight:800;font-feature-settings:'ss02'">
                                        <?= number_format((int)($o['total_amount'] ?? 0)) ?>
                                        <span style="font-size:.68rem;color:var(--ad-muted);font-weight:500">ت</span>
                                    </td>
                                    <td>
                                        <span class="badge-status" style="background:<?= $s['bg'] ?>;color:<?= $s['color'] ?>">
                                            <?= htmlspecialchars($s['label'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td style="font-size:.76rem;color:var(--ad-muted)">
                                        <?= htmlspecialchars(date('Y/m/d', strtotime($o['created_at'] ?? 'now')), ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td>
                                        <a href="/admin/order-view.php?id=<?= (int)$o['id'] ?>" class="btn btn-secondary btn-sm">مشاهده</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/_footer.php'; ?>