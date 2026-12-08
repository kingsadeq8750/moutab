<?php
/**
 * admin/slide-add.php
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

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
        $imagePath   = '';
        $thumbPath   = '';

        if ($title === '') $errors[] = 'عنوان الزامی است.';

        $uploadDir = __DIR__ . '/../assets/images/slides/';
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

        /* ─── بنر ─── */
        if (!empty($_FILES['image']['name'])) {
            $allowed = ['jpg','jpeg','png','webp','gif','svg'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                $errors[] = 'فرمت بنر نامعتبر است.';
            } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
                $errors[] = 'حجم بنر نباید بیشتر از ۳MB باشد.';
            } else {
                $fn = 'banner-' . time() . '-' . rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $fn)) {
                    $imagePath = 'assets/images/slides/' . $fn;
                }
            }
        } else {
            $errors[] = 'بنر اسلاید الزامی است.';
        }

        /* ─── بندانگشتی ─── */
        if (!empty($_FILES['thumb_image']['name'])) {
            $allowed = ['jpg','jpeg','png','webp','gif','svg'];
            $ext = strtolower(pathinfo($_FILES['thumb_image']['name'], PATHINFO_EXTENSION));

            if (in_array($ext, $allowed) && $_FILES['thumb_image']['size'] <= 2 * 1024 * 1024) {
                $fn = 'thumb-' . time() . '-' . rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['thumb_image']['tmp_name'], $uploadDir . $fn)) {
                    $thumbPath = 'assets/images/slides/' . $fn;
                }
            }
        }

        if (empty($errors)) {
            try {
                $cols = $pdo->query("SHOW COLUMNS FROM slides")->fetchAll(PDO::FETCH_COLUMN, 0);

                $fields = ['title', 'sort_order', 'status'];
                $params = [
                    ':title'  => $title,
                    ':sort_order' => $sortOrder,
                    ':status' => $status,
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
                        $fields[] = $col;
                        $params[':' . $col] = $val;
                    }
                }

                $placeholders = array_map(fn($c) => ':' . $c, $fields);
                $sql = "INSERT INTO slides (" . implode(',', $fields) . ") VALUES (" . implode(',', $placeholders) . ")";
                $pdo->prepare($sql)->execute($params);

                admin_flash('اسلاید با موفقیت اضافه شد.', 'success');
                header('Location: /admin/slides.php');
                exit;
            } catch (Exception $e) {
                $errors[] = 'خطا در ذخیره: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'افزودن اسلاید';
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

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">عنوان اسلاید *</label>
            <input type="text" name="title" required
                   value="<?= htmlspecialchars($_POST['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="مثلاً: محصولات ویژه"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">زیرعنوان</label>
            <input type="text" name="subtitle"
                   value="<?= htmlspecialchars($_POST['subtitle'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">برچسب (badge)</label>
            <input type="text" name="badge"
                   value="<?= htmlspecialchars($_POST['badge'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="جدید / ویژه / تخفیف"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">متن دکمه</label>
            <input type="text" name="button_text"
                   value="<?= htmlspecialchars($_POST['button_text'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">لینک دکمه</label>
            <input type="text" name="button_link" dir="ltr"
                   value="<?= htmlspecialchars($_POST['button_link'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="/products.php"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">
        </div>

        <div>
            <h3 style="margin:0 0 16px;font-size:.95rem;font-weight:800">تصاویر و ترتیب</h3>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">بنر (۱۷۷۰×۷۲۰) *</label>
            <input type="file" name="image" accept="image/*" required id="bannerInput"
                   style="width:100%;padding:10px;border:1.5px dashed var(--ad-border);border-radius:10px;background:#fafafa;font-size:.82rem;margin-bottom:10px">
            <div id="bannerPreview" style="margin-bottom:16px"></div>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">بندانگشتی (۲۰۰×۲۰۰)</label>
            <input type="file" name="thumb_image" accept="image/*" id="thumbInput"
                   style="width:100%;padding:10px;border:1.5px dashed var(--ad-border);border-radius:10px;background:#fafafa;font-size:.82rem;margin-bottom:10px">
            <div id="thumbPreview" style="margin-bottom:16px"></div>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">ترتیب</label>
            <input type="number" name="sort_order" value="<?= (int)($_POST['sort_order'] ?? 0) ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;direction:ltr;margin-bottom:16px;outline:none">

            <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;cursor:pointer">
                <input type="checkbox" name="status" value="1" checked
                       style="width:18px;height:18px;accent-color:var(--ad-brand);margin:0">
                <span>فعال (نمایش در سایت)</span>
            </label>
        </div>
    </div>

    <div style="margin-top:26px;padding-top:20px;border-top:1px solid var(--ad-border);display:flex;gap:10px">
        <button type="submit" class="btn btn-primary">💾 ذخیره اسلاید</button>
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
preview('thumbInput', 'thumbPreview');
</script>

<?php include __DIR__ . '/_footer.php'; ?>