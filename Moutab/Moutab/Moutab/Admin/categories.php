<?php
/**
 * admin/categories.php — مدیریت دسته‌بندی‌ها
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

/* ─── افزودن ─── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_verify()) {
    $title     = trim($_POST['title']       ?? '');
    $slug      = trim($_POST['slug']        ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $status    = isset($_POST['status']) ? 1 : 0;

    if ($title === '') {
        admin_flash('نام دسته الزامی است.', 'error');
    } else {
        if ($slug === '') {
            $slug = preg_replace('/[^a-zA-Z0-9\-_]+/', '-', $title);
            $slug = trim($slug, '-') ?: 'cat-' . time();
        }

        try {
            /* یکتایی slug */
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = :s LIMIT 1");
            $stmt->execute([':s' => $slug]);
            if ($stmt->fetch()) $slug .= '-' . time();

            $pdo->prepare("
                INSERT INTO categories (title, slug, sort_order, status)
                VALUES (:t, :s, :o, :st)
            ")->execute([
                ':t' => $title, ':s' => $slug, ':o' => $sortOrder, ':st' => $status,
            ]);

            admin_flash('دسته‌بندی اضافه شد.', 'success');
        } catch (Exception $e) {
            admin_flash('خطا: ' . $e->getMessage(), 'error');
        }
    }

    header('Location: /admin/categories.php');
    exit;
}

/* ─── حذف ─── */
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        try {
            $pdo->prepare("DELETE FROM categories WHERE id = :id")->execute([':id' => $delId]);
            admin_flash('دسته‌بندی حذف شد.', 'success');
        } catch (Exception $e) {
            admin_flash('خطا: ' . $e->getMessage(), 'error');
        }
    }
    header('Location: /admin/categories.php');
    exit;
}

/* ─── لیست ─── */
$categories = [];
try {
    $categories = $pdo->query("
        SELECT c.*,
               (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS products_count
        FROM categories c
        ORDER BY c.sort_order ASC, c.id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$pageTitle = 'دسته‌بندی‌ها';
include __DIR__ . '/_header.php';
?>

<!-- فرم افزودن -->
<div class="card">
    <h2 class="card-title">افزودن دسته‌بندی جدید</h2>

    <form method="post" style="display:grid;grid-template-columns:2fr 1fr 100px auto;gap:10px;align-items:end">
        <?= admin_csrf_field() ?>

        <div>
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">نام دسته *</label>
            <input type="text" name="title" required placeholder="مثلاً: مراقبت پوست"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;outline:none">
        </div>

        <div>
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">نامک (اختیاری)</label>
            <input type="text" name="slug" dir="ltr" placeholder="auto"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;outline:none">
        </div>

        <div>
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">ترتیب</label>
            <input type="number" name="sort_order" value="0" dir="ltr"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;outline:none">
        </div>

        <div style="display:flex;align-items:center;gap:10px">
            <label style="display:flex;align-items:center;gap:6px;font-size:.84rem;cursor:pointer;white-space:nowrap">
                <input type="checkbox" name="status" value="1" checked
                       style="width:18px;height:18px;accent-color:var(--ad-brand);margin:0">
                فعال
            </label>
            <button type="submit" class="btn btn-primary" style="height:44px">+ افزودن</button>
        </div>
    </form>
</div>

<!-- لیست -->
<div class="card">
    <h2 class="card-title">دسته‌بندی‌های موجود (<?= count($categories) ?>)</h2>

    <?php if (empty($categories)): ?>
        <div class="admin-empty" style="border:none;padding:40px">
            <div class="icon">📂</div>
            <p>هنوز دسته‌ای وجود ندارد.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width:60px">#</th>
                        <th>نام</th>
                        <th>نامک</th>
                        <th>محصولات</th>
                        <th>ترتیب</th>
                        <th>وضعیت</th>
                        <th style="width:140px">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><?= (int)$c['id'] ?></td>
                            <td style="font-weight:700"><?= htmlspecialchars($c['title'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><code style="font-family:monospace;direction:ltr;color:var(--ad-muted);font-size:.78rem"><?= htmlspecialchars($c['slug'], ENT_QUOTES, 'UTF-8') ?></code></td>
                            <td>
                                <span style="background:#f0f0f4;padding:3px 10px 4px;border-radius:999px;font-weight:700;font-size:.78rem">
                                    <?= (int)($c['products_count'] ?? 0) ?>
                                </span>
                            </td>
                            <td><?= (int)($c['sort_order'] ?? 0) ?></td>
                            <td>
                                <span class="badge-status <?= (int)$c['status'] === 1 ? 'on' : 'off' ?>">
                                    <?= (int)$c['status'] === 1 ? 'فعال' : 'غیرفعال' ?>
                                </span>
                            </td>
                            <td>
                                <a href="/admin/category-edit.php?id=<?= (int)$c['id'] ?>" class="btn btn-secondary btn-sm">ویرایش</a>
                                <a href="?delete=<?= (int)$c['id'] ?>" onclick="return confirm('این دسته حذف شود؟')"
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