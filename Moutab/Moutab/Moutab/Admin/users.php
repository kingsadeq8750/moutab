<?php
/**
 * admin/users.php
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$where  = ["1=1"];
$params = [];

if ($search !== '') {
    $where[] = "(u.name LIKE :q OR u.phone LIKE :q2 OR u.email LIKE :q3)";
    $params[':q']  = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}

$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users u WHERE $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$users = [];
try {
    $stmt = $pdo->prepare("
        SELECT u.*,
               (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS orders_count,
               (SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o WHERE o.user_id = u.id) AS total_spent
        FROM users u
        WHERE $whereSql
        ORDER BY u.id DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

function users_url(array $o = []) {
    $p = array_merge($_GET, $o);
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null && $v !== 0 && $v !== '0');
    return '/admin/users.php' . ($p ? '?' . http_build_query($p) : '');
}

$pageTitle = 'کاربران';
include __DIR__ . '/_header.php';
?>

<form method="get" class="card" style="padding:14px">
    <div style="display:grid;grid-template-columns:1fr auto;gap:10px">
        <input type="text" name="q" placeholder="جستجو در نام، موبایل یا ایمیل..."
               value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
               style="height:42px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;outline:none">
        <button type="submit" class="btn btn-primary" style="height:42px">جستجو</button>
    </div>
    <?php if ($search !== ''): ?>
        <div style="margin-top:8px">
            <a href="/admin/users.php" style="font-size:.8rem;color:var(--ad-muted)">✕ حذف فیلتر</a>
        </div>
    <?php endif; ?>
</form>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:16px">
        <h2 class="card-title" style="margin:0;padding:0;border:none"><?= number_format($total) ?> کاربر</h2>
        <span style="font-size:.8rem;color:var(--ad-muted)">صفحه <?= $page ?> از <?= $pages ?></span>
    </div>

    <?php if (empty($users)): ?>
        <div class="admin-empty" style="border:none;padding:40px">
            <div class="icon">👥</div>
            <p>کاربری یافت نشد.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width:60px">#</th>
                        <th>کاربر</th>
                        <th>ایمیل</th>
                        <th>سفارش‌ها</th>
                        <th>مجموع خرید</th>
                        <th>وضعیت</th>
                        <th>تاریخ عضویت</th>
                        <th style="width:100px">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u):
                        $initial = mb_substr(trim($u['name'] ?: $u['phone']), 0, 1, 'UTF-8');
                    ?>
                        <tr>
                            <td style="color:var(--ad-muted)"><?= (int)$u['id'] ?></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px">
                                    <span style="width:36px;height:36px;background:var(--ad-brand);color:#fff;border-radius:50%;display:grid;place-items:center;font-weight:800;font-size:.85rem;flex-shrink:0">
                                        <?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <div>
                                        <div style="font-weight:700"><?= htmlspecialchars($u['name'] ?: 'بدون نام', ENT_QUOTES, 'UTF-8') ?></div>
                                        <div style="font-size:.72rem;color:var(--ad-muted);direction:ltr"><?= htmlspecialchars($u['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td style="font-size:.82rem;direction:ltr;color:var(--ad-muted)">
                                <?= htmlspecialchars($u['email'] ?: '—', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td style="text-align:center">
                                <span style="background:#f0f0f4;padding:2px 10px 3px;border-radius:999px;font-weight:700;font-size:.76rem">
                                    <?= (int)($u['orders_count'] ?? 0) ?>
                                </span>
                            </td>
                            <td style="font-weight:800;font-feature-settings:'ss02'">
                                <?= number_format((int)($u['total_spent'] ?? 0)) ?>
                                <span style="font-size:.68rem;color:var(--ad-muted);font-weight:500">ت</span>
                            </td>
                            <td>
                                <span class="badge-status <?= (int)($u['is_active'] ?? 1) === 1 ? 'on' : 'off' ?>">
                                    <?= (int)($u['is_active'] ?? 1) === 1 ? 'فعال' : 'غیرفعال' ?>
                                </span>
                            </td>
                            <td style="font-size:.76rem;color:var(--ad-muted)">
                                <?= htmlspecialchars(date('Y/m/d', strtotime($u['created_at'] ?? 'now')), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <a href="/admin/user-view.php?id=<?= (int)$u['id'] ?>" class="btn btn-secondary btn-sm">مشاهده</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav style="display:flex;justify-content:center;gap:6px;margin-top:20px;flex-wrap:wrap">
                <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++):
                    $active = $i === $page;
                    $style = $active ? 'background:var(--ad-brand);color:#fff;border-color:var(--ad-brand)' : '';
                ?>
                    <a class="btn btn-secondary btn-sm" style="<?= $style ?>"
                       href="<?= htmlspecialchars(users_url(['page' => $i]), ENT_QUOTES, 'UTF-8') ?>"><?= $i ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>