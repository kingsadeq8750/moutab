<?php
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /admin/categories.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$cat = $stmt->fetch();
if (!$cat) { header('Location: /admin/categories.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_verify()) {
    $title     = trim($_POST['title'] ?? '');
    $slug      = trim($_POST['slug']  ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $status    = isset($_POST['status']) ? 1 : 0;

    if ($title === '') {
        admin_flash('نام دسته الزامی است.', 'error');
    } else {
        if ($slug === '') $slug = 'cat-' . $id;

        /* یکتایی */
        $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = :s AND id != :id LIMIT 1");
        $stmt->execute([':s' => $slug, ':id' => $id]);
        if ($stmt->fetch()) $slug .= '-' . time();

        $pdo->prepare("
            UPDATE categories SET title = :t, slug = :s, sort_order = :o, status = :st
            WHERE id = :id
        ")->execute([
            ':t' => $title, ':s' => $slug, ':o' => $sortOrder, ':st' => $status, ':id' => $id,
        ]);

        admin_flash('دسته‌بندی ذخیره شد.', 'success');
        header('Location: /admin/categories.php');
        exit;
    }
}

$pageTitle = 'ویرایش دسته‌بندی';
include __DIR__ . '/_header.php';
?>

<div class="card">
    <h2 class="card-title">ویرایش: <?= htmlspecialchars($cat['title'], ENT_QUOTES, 'UTF-8') ?></h2>

    <form method="post" style="max-width:600px">
        <?= admin_csrf_field() ?>

        <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">نام دسته *</label>
        <input type="text" name="title" required value="<?= htmlspecialchars($cat['title'], ENT_QUOTES, 'UTF-8') ?>"
               style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

        <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">نامک (slug)</label>
        <input type="text" name="slug" dir="ltr" value="<?= htmlspecialchars($cat['slug'], ENT_QUOTES, 'UTF-8') ?>"
               style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

        <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">ترتیب</label>
        <input type="number" name="sort_order" dir="ltr" value="<?= (int)($cat['sort_order'] ?? 0) ?>"
               style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

        <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;margin-bottom:22px;cursor:pointer">
            <input type="checkbox" name="status" value="1" <?= (int)$cat['status'] === 1 ? 'checked' : '' ?>
                   style="width:18px;height:18px;accent-color:var(--ad-brand);margin:0">
            <span>فعال</span>
        </label>

        <div style="display:flex;gap:10px">
            <button type="submit" class="btn btn-primary">💾 ذخیره</button>
            <a href="/admin/categories.php" class="btn btn-secondary">انصراف</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/_footer.php'; ?>