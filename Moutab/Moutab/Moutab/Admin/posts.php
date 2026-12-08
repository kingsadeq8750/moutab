<?php
/**
 * admin/posts.php — لیست پست‌های وبلاگ
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

/* ─── فیلتر ─── */
$search  = trim($_GET['q'] ?? '');
$catId   = (int)($_GET['cat'] ?? 0);
$status  = $_GET['status'] ?? '';
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$where  = ["1=1"];
$params = [];

if ($search !== '') {
    $where[] = "(p.title LIKE :q OR p.slug LIKE :q2)";
    $params[':q']  = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}
if ($catId > 0) {
    $where[] = "p.category_id = :cid";
    $params[':cid'] = $catId;
}
if ($status === '1' || $status === '0') {
    $where[] = "p.status = :st";
    $params[':st'] = (int)$status;
}

$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM posts p WHERE $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

/* ─── لیست ─── */
$posts = [];
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.title AS cat_title
        FROM posts p
        LEFT JOIN post_categories c ON c.id = p.category_id
        WHERE $whereSql
        ORDER BY p.published_at DESC, p.id DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ─── دسته‌ها ─── */
$cats = [];
try {
    $cats = $pdo->query("SELECT id, title FROM post_categories WHERE status = 1 ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

function posts_url(array $o = []) {
    $p = array_merge($_GET, $o);
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null && $v !== 0 && $v !== '0');
    return '/admin/posts.php' . ($p ? '?' . http_build_query($p) : '');
}

function post_date_fa(string $d): string {
    if (!$d) return '-';
    $ts = strtotime($d);
    $m = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];
    return date('d', $ts) . ' ' . $m[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

$pageTitle = 'مدیریت وبلاگ';
$topbarAction = '<a href="/admin/post-add.php" class="btn btn-primary">+ پست جدید</a>';
include __DIR__ . '/_header.php';
?>

<!-- فیلتر -->
<form method="get" class="card" style="padding:14px">
    <div style="display:grid;grid-template-columns:1fr auto auto auto;gap:10px;align-items:center">
        <input type="text" name="q" placeholder="جستجو در عنوان یا اسلاگ..."
               value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
               style="height:42px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;outline:none">

        <select name="cat" style="height:42px;padding:0 12px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;background:#fff">
            <option value="">همه دسته‌ها</option>
            <?php foreach ($cats as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $catId === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['title'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="status" style="height:42px;padding:0 12px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;background:#fff">
            <option value="">همه</option>
            <option value="1" <?= $status === '1' ? 'selected' : '' ?>>منتشر شده</option>
            <option value="0" <?= $status === '0' ? 'selected' : '' ?>>پیش‌نویس</option>
        </select>

        <button type="submit" class="btn btn-primary" style="height:42px">اعمال</button>
    </div>
</form>

<!-- لیست -->
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:16px">
        <h2 class="card-title" style="margin:0;padding:0;border:none"><?= number_format($total) ?> پست</h2>
        <span style="font-size:.8rem;color:var(--ad-muted)">صفحه <?= $page ?> از <?= $pages ?></span>
    </div>

    <?php if (empty($posts)): ?>
        <div class="admin-empty" style="border:none;padding:40px">
            <div class="icon">📝</div>
            <p>هنوز پستی نوشته نشده است.</p>
            <a href="/admin/post-add.php" class="btn btn-primary">+ نوشتن اولین پست</a>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width:80px">کاور</th>
                        <th>عنوان</th>
                        <th>دسته</th>
                        <th>بازدید</th>
                        <th>وضعیت</th>
                        <th>تاریخ</th>
                        <th style="width:160px">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $p):
                        $coverOk = !empty($p['cover']) && file_exists(__DIR__ . '/../' . $p['cover']);
                    ?>
                        <tr>
                            <td>
                                <?php if ($coverOk): ?>
                                    <img src="/<?= htmlspecialchars(ltrim($p['cover'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                                         style="width:64px;height:48px;object-fit:cover;border-radius:8px;display:block">
                                <?php else: ?>
                                    <div class="no-img" style="width:64px;height:48px;font-size:.6rem">بدون</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight:700"><?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div style="font-size:.72rem;color:var(--ad-muted);direction:ltr">
                                    <?= htmlspecialchars($p['slug'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <?php if ((int)($p['is_featured'] ?? 0) === 1): ?>
                                    <span style="background:#fff8e1;color:#a57500;padding:1px 8px 2px;border-radius:999px;font-size:.66rem;font-weight:700;display:inline-block;margin-top:4px">
                                        ⭐ ویژه
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:.82rem;color:var(--ad-muted)">
                                <?= htmlspecialchars($p['cat_title'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td style="font-feature-settings:'ss02'"><?= number_format((int)($p['views'] ?? 0)) ?></td>
                            <td>
                                <span class="badge-status <?= (int)$p['status'] === 1 ? 'on' : 'off' ?>">
                                    <?= (int)$p['status'] === 1 ? 'منتشر' : 'پیش‌نویس' ?>
                                </span>
                            </td>
                            <td style="font-size:.76rem;color:var(--ad-muted)">
                                <?= htmlspecialchars(post_date_fa($p['published_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px">
                                    <a href="/blog-post.php?slug=<?= urlencode($p['slug']) ?>" target="_blank"
                                       class="btn btn-secondary btn-sm" title="مشاهده">👁</a>
                                    <a href="/admin/post-edit.php?id=<?= (int)$p['id'] ?>" class="btn btn-secondary btn-sm">ویرایش</a>
                                    <a href="/admin/post-delete.php?id=<?= (int)$p['id'] ?>"
                                       onclick="return confirm('«<?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?>» حذف شود؟')"
                                       class="btn btn-danger btn-sm">حذف</a>
                                </div>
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
                       href="<?= htmlspecialchars(posts_url(['page' => $i]), ENT_QUOTES, 'UTF-8') ?>"><?= $i ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>