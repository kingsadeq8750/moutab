<?php
/**
 * admin/coupons.php — مدیریت کدهای تخفیف
 * مسیر: public_html/admin/coupons.php
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

/* ═══════════════════════════════════════════════════════
   حذف
═══════════════════════════════════════════════════════ */
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        try {
            $pdo->prepare("DELETE FROM coupons WHERE id = :id")->execute([':id' => $delId]);
            admin_flash('کد تخفیف حذف شد.', 'success');
        } catch (Exception $e) {
            admin_flash('خطا در حذف: ' . $e->getMessage(), 'error');
        }
    }
    header('Location: /admin/coupons.php');
    exit;
}

/* ═══════════════════════════════════════════════════════
   فعال / غیرفعال سریع
═══════════════════════════════════════════════════════ */
if (isset($_GET['toggle'])) {
    $tid = (int)$_GET['toggle'];
    if ($tid > 0) {
        try {
            $pdo->prepare("UPDATE coupons SET is_active = 1 - is_active WHERE id = :id")
                ->execute([':id' => $tid]);
            admin_flash('وضعیت کد تخفیف تغییر کرد.', 'success');
        } catch (Exception $e) {
            admin_flash('خطا: ' . $e->getMessage(), 'error');
        }
    }
    header('Location: /admin/coupons.php');
    exit;
}

/* ═══════════════════════════════════════════════════════
   فیلترها
═══════════════════════════════════════════════════════ */
$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$where  = ["1=1"];
$params = [];

if ($search !== '') {
    $where[] = "(code LIKE :q OR description LIKE :q2)";
    $params[':q']  = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}

if ($status === 'active') {
    $where[] = "is_active = 1 AND (expires_at IS NULL OR expires_at > NOW()) AND (usage_limit = 0 OR used_count < usage_limit)";
} elseif ($status === 'inactive') {
    $where[] = "is_active = 0";
} elseif ($status === 'expired') {
    $where[] = "expires_at IS NOT NULL AND expires_at < NOW()";
}

$whereSql = implode(' AND ', $where);

/* ═══════════════════════════════════════════════════════
   شمارش
═══════════════════════════════════════════════════════ */
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM coupons WHERE $whereSql");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
} catch (Exception $e) {
    $total = 0;
}
$pages  = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

/* ═══════════════════════════════════════════════════════
   لیست کدها
═══════════════════════════════════════════════════════ */
$coupons = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM coupons
        WHERE $whereSql
        ORDER BY id DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $coupons = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    $coupons = [];
}

/* ═══════════════════════════════════════════════════════
   آمار کلی (فیلترنشده)
═══════════════════════════════════════════════════════ */
$stats = [
    'total'    => 0,
    'active'   => 0,
    'expired'  => 0,
    'used'     => 0,
];

try {
    $stats['total']   = (int)$pdo->query("SELECT COUNT(*) FROM coupons")->fetchColumn();
    $stats['active']  = (int)$pdo->query("
        SELECT COUNT(*) FROM coupons
        WHERE is_active = 1
          AND (expires_at IS NULL OR expires_at > NOW())
          AND (usage_limit = 0 OR used_count < usage_limit)
    ")->fetchColumn();
    $stats['expired'] = (int)$pdo->query("
        SELECT COUNT(*) FROM coupons
        WHERE expires_at IS NOT NULL AND expires_at < NOW()
    ")->fetchColumn();
    $stats['used']    = (int)$pdo->query("
        SELECT COALESCE(SUM(used_count), 0) FROM coupons
    ")->fetchColumn();
} catch (Exception $e) {}

/* ═══════════════════════════════════════════════════════
   Helper: URL با پارامترها
═══════════════════════════════════════════════════════ */
function coupons_url(array $override = []) {
    $params = array_merge($_GET, $override);
    $params = array_filter($params, function ($v) {
        return $v !== '' && $v !== null && $v !== 0 && $v !== '0';
    });
    return '/admin/coupons.php' . ($params ? '?' . http_build_query($params) : '');
}

$pageTitle = 'کدهای تخفیف';
$topbarAction = '<a href="/admin/coupon-add.php" class="btn btn-primary">+ کد جدید</a>';
include __DIR__ . '/_header.php';
?>

<!-- ═══════════════════════════════════════════════════════
     STATS
═══════════════════════════════════════════════════════ -->
<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px">

    <div class="stat-box">
        <div class="icon">🎟️</div>
        <div class="value"><?= number_format($stats['total']) ?></div>
        <div class="label">کل کدها</div>
    </div>

    <div class="stat-box spent">
        <div class="icon">✅</div>
        <div class="value"><?= number_format($stats['active']) ?></div>
        <div class="label">کدهای فعال</div>
    </div>

    <div class="stat-box pending">
        <div class="icon">⏰</div>
        <div class="value"><?= number_format($stats['expired']) ?></div>
        <div class="label">منقضی شده</div>
    </div>

    <div class="stat-box info">
        <div class="icon">📊</div>
        <div class="value"><?= number_format($stats['used']) ?></div>
        <div class="label">مجموع استفاده</div>
    </div>

</div>

<!-- ═══════════════════════════════════════════════════════
     فیلترها
═══════════════════════════════════════════════════════ -->
<form method="get" class="card" style="padding:14px">
    <div style="display:grid;grid-template-columns:1fr auto auto;gap:10px;align-items:center">

        <input type="text" name="q"
               placeholder="جستجو در کد یا توضیح..."
               value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
               style="height:42px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;outline:none">

        <select name="status"
                style="height:42px;padding:0 12px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;background:#fff">
            <option value="">همه وضعیت‌ها</option>
            <option value="active"   <?= $status === 'active'   ? 'selected' : '' ?>>فعال</option>
            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>غیرفعال</option>
            <option value="expired"  <?= $status === 'expired'  ? 'selected' : '' ?>>منقضی شده</option>
        </select>

        <button type="submit" class="btn btn-primary" style="height:42px">اعمال</button>
    </div>

    <?php if ($search !== '' || $status !== ''): ?>
        <div style="margin-top:10px">
            <a href="/admin/coupons.php" style="font-size:.8rem;color:var(--ad-muted)">
                ✕ حذف فیلترها
            </a>
        </div>
    <?php endif; ?>
</form>

<!-- ═══════════════════════════════════════════════════════
     جدول
═══════════════════════════════════════════════════════ -->
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:16px;flex-wrap:wrap;gap:10px">
        <h2 class="card-title" style="margin:0;padding:0;border:none">
            <?= number_format($total) ?> کد تخفیف
        </h2>
        <span style="font-size:.8rem;color:var(--ad-muted)">
            صفحه <?= $page ?> از <?= $pages ?>
        </span>
    </div>

    <?php if (empty($coupons)): ?>

        <div class="admin-empty" style="border:none;padding:40px">
            <div class="icon">🎟️</div>
            <p>کد تخفیفی یافت نشد.</p>
            <a href="/admin/coupon-add.php" class="btn btn-primary">+ ساخت اولین کد</a>
        </div>

    <?php else: ?>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width:180px">کد</th>
                        <th>تخفیف</th>
                        <th>حداقل مبلغ</th>
                        <th>سقف تخفیف</th>
                        <th style="width:150px">استفاده</th>
                        <th>انقضا</th>
                        <th>وضعیت</th>
                        <th style="width:200px">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($coupons as $c):
                        $isExpired = !empty($c['expires_at']) && strtotime($c['expires_at']) < time();
                        $isFull    = (int)$c['usage_limit'] > 0 && (int)$c['used_count'] >= (int)$c['usage_limit'];
                        $isActive  = (int)$c['is_active'] === 1 && !$isExpired && !$isFull;
                    ?>
                        <tr>

                            <!-- کد + توضیح -->
                            <td>
                                <code style="font-family:ui-monospace,monospace;direction:ltr;color:var(--ad-brand);font-weight:800;font-size:.82rem;background:#faf5f8;padding:4px 10px;border-radius:6px;display:inline-block;letter-spacing:.5px">
                                    <?= htmlspecialchars($c['code'], ENT_QUOTES, 'UTF-8') ?>
                                </code>
                                <?php if (!empty($c['description'])): ?>
                                    <div style="font-size:.72rem;color:var(--ad-muted);margin-top:4px;line-height:1.5">
                                        <?= htmlspecialchars($c['description'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- تخفیف -->
                            <td style="font-weight:800;font-feature-settings:'ss02';white-space:nowrap">
                                <?php if ($c['type'] === 'percent'): ?>
                                    ٪<?= (int)$c['value'] ?>
                                <?php else: ?>
                                    <?= number_format((int)$c['value']) ?>
                                    <span style="font-size:.7rem;color:var(--ad-muted);font-weight:500">ت</span>
                                <?php endif; ?>
                            </td>

                            <!-- حداقل مبلغ -->
                            <td style="font-size:.82rem;font-feature-settings:'ss02';white-space:nowrap">
                                <?php if ((int)$c['min_amount'] > 0): ?>
                                    <?= number_format((int)$c['min_amount']) ?>
                                    <span style="font-size:.7rem;color:var(--ad-muted)">ت</span>
                                <?php else: ?>
                                    <span style="color:var(--ad-muted)">—</span>
                                <?php endif; ?>
                            </td>

                            <!-- سقف تخفیف -->
                            <td style="font-size:.82rem;font-feature-settings:'ss02';white-space:nowrap">
                                <?php if ((int)$c['max_discount'] > 0): ?>
                                    <?= number_format((int)$c['max_discount']) ?>
                                    <span style="font-size:.7rem;color:var(--ad-muted)">ت</span>
                                <?php else: ?>
                                    <span style="color:var(--ad-muted);font-size:.75rem">بی‌نهایت</span>
                                <?php endif; ?>
                            </td>

                            <!-- استفاده -->
                            <td>
                                <div style="font-weight:800;font-feature-settings:'ss02';font-size:.88rem">
                                    <?= (int)$c['used_count'] ?>
                                    <?php if ((int)$c['usage_limit'] > 0): ?>
                                        <span style="color:var(--ad-muted);font-size:.75rem;font-weight:500">
                                            / <?= (int)$c['usage_limit'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color:var(--ad-muted);font-size:.75rem;font-weight:500">/ ∞</span>
                                    <?php endif; ?>
                                </div>

                                <?php if ((int)$c['usage_limit'] > 0):
                                    $pct = min(100, round((int)$c['used_count'] / (int)$c['usage_limit'] * 100));
                                    $barColor = $pct >= 100 ? '#c0392b' : ($pct >= 80 ? '#f39c12' : '#27ae60');
                                ?>
                                    <div style="height:4px;background:#eee;border-radius:2px;margin-top:6px;overflow:hidden;width:90px">
                                        <div style="height:100%;width:<?= $pct ?>%;background:<?= $barColor ?>;border-radius:2px;transition:width .3s"></div>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- انقضا -->
                            <td style="font-size:.76rem;color:var(--ad-muted);font-feature-settings:'ss02';white-space:nowrap">
                                <?php if (!empty($c['expires_at'])): ?>
                                    <?= htmlspecialchars(date('Y/m/d', strtotime($c['expires_at'])), ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($isExpired): ?>
                                        <div style="color:#c0392b;font-weight:700;font-size:.68rem;margin-top:2px">
                                            منقضی شده
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span style="color:var(--ad-muted);font-size:.75rem">بدون انقضا</span>
                                <?php endif; ?>
                            </td>

                            <!-- وضعیت -->
                            <td>
                                <?php if ($isActive): ?>
                                    <span class="badge-status on">فعال</span>
                                <?php elseif ($isExpired): ?>
                                    <span class="badge-status off">منقضی</span>
                                <?php elseif ($isFull): ?>
                                    <span class="badge-status off">تکمیل</span>
                                <?php else: ?>
                                    <span class="badge-status off">غیرفعال</span>
                                <?php endif; ?>
                            </td>

                            <!-- عملیات -->
                            <td>
                                <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">

                                    <!-- تاریخچه -->
                                    <a href="/admin/coupon-uses.php?id=<?= (int)$c['id'] ?>"
                                       class="btn btn-secondary btn-sm"
                                       title="تاریخچه استفاده"
                                       style="padding:6px 10px">📊</a>

                                    <!-- ویرایش -->
                                    <a href="/admin/coupon-edit.php?id=<?= (int)$c['id'] ?>"
                                       class="btn btn-secondary btn-sm">ویرایش</a>

                                    <!-- toggle -->
                                    <a href="?toggle=<?= (int)$c['id'] ?>"
                                       class="btn btn-secondary btn-sm"
                                       title="<?= (int)$c['is_active'] === 1 ? 'غیرفعال کن' : 'فعال کن' ?>"
                                       style="padding:6px 10px">
                                        <?= (int)$c['is_active'] === 1 ? '🚫' : '✅' ?>
                                    </a>

                                    <!-- حذف -->
                                    <a href="?delete=<?= (int)$c['id'] ?>"
                                       onclick="return confirm('کد «<?= htmlspecialchars($c['code'], ENT_QUOTES, 'UTF-8') ?>» حذف شود؟');"
                                       class="btn btn-danger btn-sm"
                                       title="حذف"
                                       style="padding:6px 10px">×</a>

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
                    <a href="<?= htmlspecialchars(coupons_url(['page' => $page - 1]), ENT_QUOTES, 'UTF-8') ?>"
                       class="btn btn-secondary btn-sm">‹ قبلی</a>
                <?php endif; ?>

                <?php
                    $start = max(1, $page - 2);
                    $end   = min($pages, $page + 2);

                    if ($start > 1) {
                        echo '<a class="btn btn-secondary btn-sm" href="' . htmlspecialchars(coupons_url(['page' => 1])) . '">1</a>';
                        if ($start > 2) echo '<span style="padding:0 4px;color:var(--ad-muted)">…</span>';
                    }

                    for ($i = $start; $i <= $end; $i++) {
                        $active = $i === $page;
                        $style  = $active ? 'background:var(--ad-brand);color:#fff;border-color:var(--ad-brand)' : '';
                        echo '<a class="btn btn-secondary btn-sm" style="' . $style . '" href="' .
                             htmlspecialchars(coupons_url(['page' => $i])) . '">' . $i . '</a>';
                    }

                    if ($end < $pages) {
                        if ($end < $pages - 1) echo '<span style="padding:0 4px;color:var(--ad-muted)">…</span>';
                        echo '<a class="btn btn-secondary btn-sm" href="' . htmlspecialchars(coupons_url(['page' => $pages])) . '">' . $pages . '</a>';
                    }
                ?>

                <?php if ($page < $pages): ?>
                    <a href="<?= htmlspecialchars(coupons_url(['page' => $page + 1]), ENT_QUOTES, 'UTF-8') ?>"
                       class="btn btn-secondary btn-sm">بعدی ›</a>
                <?php endif; ?>

            </nav>
        <?php endif; ?>

    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>