<?php
/**
 * admin/post-categories.php
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

/* افزودن */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_verify()) {
    $title     = trim($_POST['title'] ?? '');
    $slug      = trim($_POST['slug'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $status    = isset($_POST['status']) ? 1 : 0;

    if ($title === '') {
        admin_flash('نام دسته الزامی است.', 'error');
    } else {
        if ($slug === '') {
            $slug = preg_replace('/[^a-zA-Z0-9\-_]+/', '-', $title);
            $slug = trim($slug, '-') ?: 'pcat-' . time();
        }

        try {
            $stmt = $pdo->prepare("SELECT id FROM post_categories WHERE slug = :s LIMIT 1");
            $stmt->execute([':s' => $slug]);
            if ($stmt->fetch()) $slug .= '-' . time();

            $pdo->prepare("INSERT INTO post_categories (title, slug, sort_order, status) VALUES (:t, :s, :o, :st)")
                ->execute([':t' => $title, ':s' => $slug, ':o' => $sortOrder, ':st' => $status]);
            admin_flash('دسته اضافه شد.', 'success');
        } catch (Exception $e) {
            admin_flash('خطا: ' . $e->getMessage(), 'error');
        }
    }
    header('Location: /admin/post-categories.php');
    exit;
}

/* حذف */
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        try {
            $pdo->prepare("DELETE FROM post_categories WHERE id = :id")->execute([':id' => $delId]);
            admin_flash('دسته حذف شد.', 'success');
        } catch (Exception $e) {}
    }
    header('Location: /admin/post-categories.php');
    exit;
}

$cats = [];
try {
    $cats = $pdo->query("
        SELECT c.*,
               (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id) AS posts_count
        FROM post_categories c
        ORDER BY c.sort_order ASC, c.id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$pageTitle = 'دسته‌بندی وبلاگ';
include __DIR__ . '/_header.php';
?>

<div class="card">
    <h2 class="card-title">افزودن دسته‌بندی</h2>

    <form method="post" style="display:grid;grid-template-columns:2fr 1fr 100px auto;gap:10px;align-items:end">
        <?= admin_csrf_field() ?>

        <div>
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">نام *</label>
            <input type="text" name="title" required
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;outline:none">
        </div>
        <div>
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">نامک</label>
            <input type="text" name="slug" dir="ltr" placeholder="auto"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;outline:none">
        </div>
        <div>
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">ترتیب</label>
            <input type="number" name="sort_order" value="0" dir="ltr"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;outline:none">
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <label style="display:flex;align-items:center;gap:6px;font-size:.84rem;cursor:pointer">
                <input type="checkbox" name="status" value="1" checked
                       style="width:18px;height:18px;accent-color:var(--ad-brand);margin:0">
                فعال
            </label>
            <button type="submit" class="btn btn-primary" style="height:44px">+ افزودن</button>
        </div>
    </form>
</div>

<div class="card">
    <h2 class="card-title">دسته‌ها (<?= count($cats) ?>)</h2>

    <?php if (empty($cats)): ?>
        <div class="admin-empty" style="border:none;padding:30px">
            <p>دسته‌ای وجود ندارد.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>نام</th>
                        <th>نامک</th>
                        <th>پست‌ها</th>
                        <th>ترتیب</th>
                        <th>وضعیت</th>
                        <th style="width:120px">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cats as $c): ?>
                        <tr>
                            <td><?= (int)$c['id'] ?></td>
                            <td style="font-weight:700"><?= htmlspecialchars($c['title'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><code style="font-family:monospace;direction:ltr;color:var(--ad-muted);font-size:.78rem"><?= htmlspecialchars($c['slug'], ENT_QUOTES, 'UTF-8') ?></code></td>
                            <td><span style="background:#f0f0f4;padding:2px 10px 3px;border-radius:999px;font-weight:700;font-size:.76rem"><?= (int)($c['posts_count'] ?? 0) ?></span></td>
                            <td><?= (int)($c['sort_order'] ?? 0) ?></td>
                            <td>
                                <span class="badge-status <?= (int)$c['status'] === 1 ? 'on' : 'off' ?>">
                                    <?= (int)$c['status'] === 1 ? 'فعال' : 'غیرفعال' ?>
                                </span>
                            </td>
                            <td>
                                <a href="?delete=<?= (int)$c['id'] ?>" onclick="return confirm('حذف شود؟')"
                                   class="btn btn-danger btn-sm">حذف</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>