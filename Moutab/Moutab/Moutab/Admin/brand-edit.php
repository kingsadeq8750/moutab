<?php
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /admin/brands.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM brands WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$brand = $stmt->fetch();
if (!$brand) { header('Location: /admin/brands.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_verify()) {
    $name      = trim($_POST['name'] ?? '');
    $website   = trim($_POST['website'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $status    = isset($_POST['status']) ? 1 : 0;
    $logoPath  = $brand['logo'];

    if ($name === '') $errors[] = 'نام برند الزامی است.';

    $uploadDir = __DIR__ . '/../assets/images/brands/';
    if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

    if (!empty($_FILES['logo']['name'])) {
        $allowed = ['jpg','jpeg','png','webp','gif','svg'];
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['logo']['size'] <= 2 * 1024 * 1024) {
            $fn = 'brand-' . time() . '-' . rand(1000, 9999) . '.' . $ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $uploadDir . $fn)) {
                if (!empty($brand['logo']) && file_exists(__DIR__ . '/../' . $brand['logo'])) {
                    @unlink(__DIR__ . '/../' . $brand['logo']);
                }
                $logoPath = 'assets/images/brands/' . $fn;
            }
        }
    }

    if (empty($errors)) {
        $pdo->prepare("
            UPDATE brands SET name = :n, logo = :l, website = :w, sort_order = :o, status = :s
            WHERE id = :id
        ")->execute([
            ':n' => $name, ':l' => $logoPath ?: null,
            ':w' => $website ?: null,
            ':o' => $sortOrder, ':s' => $status, ':id' => $id,
        ]);

        admin_flash('برند ذخیره شد.', 'success');
        header('Location: /admin/brands.php');
        exit;
    }
}

$pageTitle = 'ویرایش برند';
include __DIR__ . '/_header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="admin-flash error">
        <?php foreach ($errors as $e): ?><div>• <?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card">
    <h2 class="card-title">ویرایش: <?= htmlspecialchars($brand['name'], ENT_QUOTES, 'UTF-8') ?></h2>

    <form method="post" enctype="multipart/form-data" style="max-width:560px">
        <?= admin_csrf_field() ?>

        <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">نام برند *</label>
        <input type="text" name="name" required value="<?= htmlspecialchars($brand['name'], ENT_QUOTES, 'UTF-8') ?>"
               style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

        <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">وب‌سایت</label>
        <input type="url" name="website" dir="ltr" value="<?= htmlspecialchars($brand['website'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
               style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

        <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">لوگو فعلی</label>
        <?php if (!empty($brand['logo']) && file_exists(__DIR__ . '/../' . $brand['logo'])): ?>
            <img src="/<?= htmlspecialchars(ltrim($brand['logo'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                 style="max-width:140px;max-height:80px;object-fit:contain;background:#fafafa;padding:8px;border-radius:10px;border:1px solid var(--ad-border);margin-bottom:12px;display:block">
        <?php else: ?>
            <div style="width:140px;height:80px;background:#f0f0f0;border-radius:10px;display:grid;place-items:center;color:#bbb;font-size:.75rem;margin-bottom:12px">بدون لوگو</div>
        <?php endif; ?>

        <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">لوگوی جدید</label>
        <input type="file" name="logo" accept="image/*"
               style="width:100%;padding:10px;border:1.5px dashed var(--ad-border);border-radius:10px;background:#fafafa;font-size:.82rem;margin-bottom:16px">

        <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">ترتیب</label>
        <input type="number" name="sort_order" dir="ltr" value="<?= (int)($brand['sort_order'] ?? 0) ?>"
               style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

        <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;margin-bottom:22px;cursor:pointer">
            <input type="checkbox" name="status" value="1" <?= (int)$brand['status'] === 1 ? 'checked' : '' ?>
                   style="width:18px;height:18px;accent-color:var(--ad-brand);margin:0">
            <span>فعال</span>
        </label>

        <div style="display:flex;gap:10px">
            <button type="submit" class="btn btn-primary">💾 ذخیره</button>
            <a href="/admin/brands.php" class="btn btn-secondary">انصراف</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/_footer.php'; ?>