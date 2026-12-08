<?php
/**
 * admin/slide-edit.php
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /admin/slides.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM slides WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$slide = $stmt->fetch();
if (!$slide) { header('Location: /admin/slides.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_verify()) {
        $errors[] = 'نشست منقضی شده.';
    } else {
        $title       = trim($_POST['title']       ?? '');
        $subtitle    = trim($_POST['subtitle']    ?? '');
        $badge       = trim($_POST['badge']       ?? '');
        $buttonText  = trim($_POST['button_text'] ?? '');
        $buttonLink  = trim($_POST['button_link'] ?? '');
        $sortOrder   = (int)($_POST['sort_order'] ?? 0);
        $status      = isset($_POST['status']) ? 1 : 0;
        $imagePath   = $slide['image']       ?? '';
        $thumbPath   = $slide['thumb_image'] ?? '';

        if ($title === '') $errors[] = 'عنوان الزامی است.';

        $uploadDir = __DIR__ . '/../assets/images/slides/';
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

        /* ─── بنر جدید ─── */
        if (!empty($_FILES['image']['name'])) {
            $allowed = ['jpg','jpeg','png','webp','gif','svg'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

            if (in_array($ext, $allowed) && $_FILES['image']['size'] <= 3 * 1024 * 1024) {
                $fn = 'banner-' . time() . '-' . rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $fn)) {
                    if (!empty($slide['image']) && file_exists(__DIR__ . '/../' . $slide['image'])) {
                        @unlink(__DIR__ . '/../' . $slide['image']);
                    }
                    $imagePath = 'assets/images/slides/' . $fn;
                }
            }
        }

        /* ─── بندانگشتی جدید ─── */
        if (!empty($_FILES['thumb_image']['name'])) {
            $allowed = ['jpg','jpeg','png','webp','gif','svg'];
            $ext = strtolower(pathinfo($_FILES['thumb_image']['name'], PATHINFO_EXTENSION));

            if (in_array($ext, $allowed) && $_FILES['thumb_image']['size'] <= 2 * 1024 * 1024) {
                $fn = 'thumb-' . time() . '-' . rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['thumb_image']['tmp_name'], $uploadDir . $fn)) {
                    if (!empty($slide['thumb_image']) && file_exists(__DIR__ . '/../' . $slide['thumb_image'])) {
                        @unlink(__DIR__ . '/../' . $slide['thumb_image']);
                    }
                    $thumbPath = 'assets/images/slides/' . $fn;
                }
            }
        }

        if (empty($errors)) {
            try {
                $cols = $pdo->query("SHOW COLUMNS FROM slides")->fetchAll(PDO::FETCH_COLUMN, 0);

                $set = "title = :title, sort_order = :sort_order, status = :status";
                $params = [
                    ':title' => $title,
                    ':sort_order' => $sortOrder,
                    ':status' => $status,
                    ':id' => $id,
                ];

                $map = [
                    'subtitle'    => $subtitle ?: null,
                    'badge'       => $badge ?: null,
                    'button_text' => $buttonText ?: null,
                    'button_link' => $buttonLink ?: null,
                    'image'       => $imagePath ?: null,
                    'thumb_image' => $thumbPath ?: null,
                ];

                foreach ($map as $col => $val) {
                    if (in_array($col, $cols, true)) {
                        $set .= ", $col = :$col";
                        $params[":$col"] = $val;
                    }
                }

                $pdo->prepare("UPDATE slides SET $set WHERE id = :id")->execute($params);

                admin_flash('اسلاید با موفقیت ذخیره شد.', 'success');
                header('Location: /admin/slides.php');
                exit;
            } catch (Exception $e) {
                $errors[] = 'خطا در ذخیره: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'ویرایش اسلاید';
include __DIR__ . '/_header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="admin-flash error">
        <?php foreach ($errors as $e): ?><div>• <?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card">
    <?= admin_csrf_field() ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:26px">
        <div>
            <h3 style="margin:0 0 16px;font-size:.95rem;font-weight:800">اطلاعات اسلاید</h3>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">عنوان *</label>
            <input type="text" name="title" required value="<?= htmlspecialchars($slide['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">زیرعنوان</label>
            <input type="text" name="subtitle" value="<?= htmlspecialchars($slide['subtitle'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">برچسب</label>
            <input type="text" name="badge" value="<?= htmlspecialchars($slide['badge'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">متن دکمه</label>
            <input type="text" name="button_text" value="<?= htmlspecialchars($slide['button_text'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">لینک دکمه</label>
            <input type="text" name="button_link" dir="ltr" value="<?= htmlspecialchars($slide['button_link'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">
        </div>

        <div>
            <h3 style="margin:0 0 16px;font-size:.95rem;font-weight:800">تصاویر</h3>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">بنر فعلی</label>
            <?php if (!empty($slide['image']) && file_exists(__DIR__ . '/../' . $slide['image'])): ?>
                <img src="/<?= htmlspecialchars(ltrim($slide['image'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                     style="max-width:100%;max-height:100px;border-radius:10px;border:1px solid var(--ad-border);padding:4px;background:#fafafa;margin-bottom:10px;display:block">
            <?php else: ?>
                <div style="width:100%;max-width:200px;height:80px;background:#f0f0f0;border-radius:10px;display:grid;place-items:center;color:#bbb;font-size:.75rem;margin-bottom:10px">بدون بنر</div>
            <?php endif; ?>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">بنر جدید</label>
            <input type="file" name="image" accept="image/*" id="bannerInput"
                   style="width:100%;padding:10px;border:1.5px dashed var(--ad-border);border-radius:10px;background:#fafafa;font-size:.82rem;margin-bottom:10px">
            <div id="bannerPreview" style="margin-bottom:16px"></div>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">بندانگشتی فعلی</label>
            <?php if (!empty($slide['thumb_image']) && file_exists(__DIR__ . '/../' . $slide['thumb_image'])): ?>
                <img src="/<?= htmlspecialchars(ltrim($slide['thumb_image'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                     style="width:70px;height:70px;object-fit:contain;background:#fafafa;padding:5px;border-radius:10px;border:1px solid var(--ad-border);margin-bottom:10px;display:block">
            <?php else: ?>
                <div style="width:70px;height:70px;background:#f0f0f0;border-radius:10px;display:grid;place-items:center;color:#bbb;font-size:.7rem;margin-bottom:10px">—</div>
            <?php endif; ?>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">بندانگشتی جدید</label>
            <input type="file" name="thumb_image" accept="image/*" id="thumbInput"
                   style="width:100%;padding:10px;border:1.5px dashed var(--ad-border);border-radius:10px;background:#fafafa;font-size:.82rem;margin-bottom:10px">
            <div id="thumbPreview" style="margin-bottom:16px"></div>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">ترتیب</label>
            <input type="number" name="sort_order" value="<?= (int)($slide['sort_order'] ?? 0) ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;direction:ltr;margin-bottom:16px;outline:none">

            <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;cursor:pointer">
                <input type="checkbox" name="status" value="1" <?= (int)($slide['status'] ?? 0) === 1 ? 'checked' : '' ?>
                       style="width:18px;height:18px;accent-color:var(--ad-brand);margin:0">
                <span>فعال (نمایش در سایت)</span>
            </label>
        </div>
    </div>

    <div style="margin-top:26px;padding-top:20px;border-top:1px solid var(--ad-border);display:flex;gap:10px">
        <button type="submit" class="btn btn-primary">💾 ذخیره تغییرات</button>
        <a href="/admin/slides.php" class="btn btn-secondary">انصراف</a>
    </div>
</form>

<script>
function preview(inputId, previewId) {
    var input = document.getElementById(inputId);
    var box   = document.getElementById(previewId);
    if (!input || !box) return;
    input.addEventListener('change', function (e) {
        box.innerHTML = '';
        if (e.target.files && e.target.files[0]) {
            var reader = new FileReader();
            reader.onload = function (ev) {
                var img = document.createElement('img');
                img.src = ev.target.result;
                img.style.cssText = 'max-width:100%;max-height:120px;border-radius:10px;border:1px solid var(--ad-border);padding:6px;background:#fafafa';
                box.appendChild(img);
            };
            reader.readAsDataURL(e.target.files[0]);
        }
    });
}
preview('bannerInput', 'bannerPreview');
preview('thumbInput',  'thumbPreview');
</script>

<?php include __DIR__ . '/_footer.php'; ?>