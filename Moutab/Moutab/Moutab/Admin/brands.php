<?php
/**
 * admin/brands.php
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$errors = [];

/* ─── افزودن ─── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_verify()) {
    $name      = trim($_POST['name'] ?? '');
    $website   = trim($_POST['website'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $status    = isset($_POST['status']) ? 1 : 0;
    $logoPath  = '';

    if ($name === '') $errors[] = 'نام برند الزامی است.';

    $uploadDir = __DIR__ . '/../assets/images/brands/';
    if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

    if (!empty($_FILES['logo']['name'])) {
        $allowed = ['jpg','jpeg','png','webp','gif','svg'];
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed) && $_FILES['logo']['size'] <= 2 * 1024 * 1024) {
            $fn = 'brand-' . time() . '-' . rand(1000, 9999) . '.' . $ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $uploadDir . $fn)) {
                $logoPath = 'assets/images/brands/' . $fn;
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo->prepare("
                INSERT INTO brands (name, logo, website, sort_order, status)
                VALUES (:n, :l, :w, :o, :s)
            ")->execute([
                ':n' => $name, ':l' => $logoPath ?: null,
                ':w' => $website ?: null,
                ':o' => $sortOrder, ':s' => $status,
            ]);
            admin_flash('برند اضافه شد.', 'success');
            header('Location: /admin/brands.php');
            exit;
        } catch (Exception $e) {
            $errors[] = 'خطا: ' . $e->getMessage();
        }
    }
}

/* ─── حذف ─── */
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        try {
            $stmt = $pdo->prepare("SELECT logo FROM brands WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $delId]);
            $row = $stmt->fetch();
            if ($row && !empty($row['logo']) && file_exists(__DIR__ . '/../' . $row['logo'])) {
                @unlink(__DIR__ . '/../' . $row['logo']);
            }
            $pdo->prepare("DELETE FROM brands WHERE id = :id")->execute([':id' => $delId]);
            admin_flash('برند حذف شد.', 'success');
        } catch (Exception $e) {
            admin_flash('خطا: ' . $e->getMessage(), 'error');
        }
    }
    header('Location: /admin/brands.php');
    exit;
}

/* ─── لیست ─── */
$brands = [];
try {
    $brands = $pdo->query("SELECT * FROM brands ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$pageTitle = 'مدیریت برندها';
include __DIR__ . '/_header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="admin-flash error">
        <?php foreach ($errors as $e): ?><div>• <?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- افزودن -->
<div class="card">
    <h2 class="card-title">افزودن برند جدید</h2>

    <form method="post" enctype="multipart/form-data" style="display:grid;grid-template-columns:2fr 1.5fr 1fr 100px auto;gap:10px;align-items:end">
        <?= admin_csrf_field() ?>

        <div>
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">نام برند *</label>
            <input type="text" name="name" required
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;outline:none">
        </div>

        <div>
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">وب‌سایت</label>
            <input type="url" name="website" dir="ltr" placeholder="https://..."
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;outline:none">
        </div>

        <div>
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">لوگو</label>
            <input type="file" name="logo" accept="image/*"
                   style="width:100%;padding:8px;border:1.5px dashed var(--ad-border);border-radius:10px;background:#fafafa;font-size:.78rem">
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
    <h2 class="card-title">برندها (<?= count($brands) ?>)</h2>

    <?php if (empty($brands)): ?>
        <div class="admin-empty" style="border:none;padding:40px">
            <div class="icon">🏷️</div>
            <p>هنوز برندی اضافه نشده است.</p>
        </div>
    <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px;margin-top:10px">
            <?php foreach ($brands as $b):
                $logoOk = !empty($b['logo']) && file_exists(__DIR__ . '/../' . $b['logo']);
            ?>
                <div style="border:1px solid var(--ad-border);border-radius:14px;padding:16px;background:#fafafa;display:flex;flex-direction:column;gap:10px">
                    <div style="width:100%;height:80px;background:#fff;border-radius:10px;display:flex;align-items:center;justify-content:center;border:1px solid var(--ad-border)">
                        <?php if ($logoOk): ?>
                            <img src="/<?= htmlspecialchars(ltrim($b['logo'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                                 style="max-width:80%;max-height:80%;object-fit:contain">
                        <?php else: ?>
                            <span style="font-size:1.6rem;color:var(--ad-brand);font-weight:900">
                                <?= htmlspecialchars(mb_substr($b['name'], 0, 1, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div style="font-weight:800;font-size:.95rem;text-align:center">
                        <?= htmlspecialchars($b['name'], ENT_QUOTES, 'UTF-8') ?>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;font-size:.72rem;color:var(--ad-muted)">
                        <span>ترتیب: <?= (int)($b['sort_order'] ?? 0) ?></span>
                        <span class="badge-status <?= (int)$b['status'] === 1 ? 'on' : 'off' ?>">
                            <?= (int)$b['status'] === 1 ? 'فعال' : 'غیرفعال' ?>
                        </span>
                    </div>

                    <div style="display:flex;gap:6px">
                        <a href="/admin/brand-edit.php?id=<?= (int)$b['id'] ?>" class="btn btn-secondary btn-sm" style="flex:1">ویرایش</a>
                        <a href="?delete=<?= (int)$b['id'] ?>"
                           onclick="return confirm('برند حذف شود؟')"
                           class="btn btn-danger btn-sm">×</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>