<?php
/**
 * admin/product-add.php — افزودن محصول جدید
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$errors = [];

/* ─────── دسته‌ها ─────── */
$cats = [];
try {
    $cats = $pdo->query("SELECT id, title FROM categories WHERE status = 1 ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_verify()) {
        $errors[] = 'نشست منقضی شده. صفحه را رفرش کنید.';
    } else {
        $title       = trim($_POST['title']       ?? '');
        $slug        = trim($_POST['slug']        ?? '');
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $shortDesc   = trim($_POST['short_description'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price       = (int)($_POST['price']       ?? 0);
        $salePrice   = trim($_POST['sale_price']  ?? '');
        $stock       = (int)($_POST['stock']       ?? 0);
        $badge       = trim($_POST['badge']       ?? '');
        $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;
        $status      = isset($_POST['status']) ? 1 : 0;
        $imagePath   = '';

        /* Validation */
        if ($title === '') $errors[] = 'نام محصول الزامی است.';
        if ($price <= 0)   $errors[] = 'قیمت باید بزرگ‌تر از صفر باشد.';

        /* Slug */
        if ($slug === '') {
            $slug = preg_replace('/[^a-zA-Z0-9\-_]+/', '-', $title);
            $slug = trim($slug, '-');
            if ($slug === '') $slug = 'product-' . time();
        }

        /* بررسی تکراری */
        $stmt = $pdo->prepare("SELECT id FROM products WHERE slug = :s LIMIT 1");
        $stmt->execute([':s' => $slug]);
        if ($stmt->fetch()) $slug .= '-' . time();

        /* Upload عکس اصلی */
        $uploadDir = __DIR__ . '/../assets/images/products/';
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

        if (!empty($_FILES['image']['name'])) {
            $allowed = ['jpg','jpeg','png','webp','gif','svg'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed)) {
                $errors[] = 'فرمت عکس باید jpg, png, webp, gif یا svg باشد.';
            } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
                $errors[] = 'حجم عکس نباید بیشتر از ۳ مگابایت باشد.';
            } else {
                $fileName = 'product-' . time() . '-' . rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $fileName)) {
                    $imagePath = 'assets/images/products/' . $fileName;
                } else {
                    $errors[] = 'خطا در آپلود عکس.';
                }
            }
        }

        if (empty($errors)) {
            try {
                /* بررسی ستون‌های جدول */
                $cols = $pdo->query("SHOW COLUMNS FROM products")->fetchAll(PDO::FETCH_COLUMN, 0);

                $fields = ['title', 'slug', 'price', 'stock', 'status'];
                $params = [
                    ':title'  => $title,
                    ':slug'   => $slug,
                    ':price'  => $price,
                    ':stock'  => $stock,
                    ':status' => $status,
                ];

                $map = [
                    'category_id'       => $categoryId > 0 ? $categoryId : null,
                    'short_description' => $shortDesc ?: null,
                    'description'       => $description ?: null,
                    'sale_price'        => $salePrice !== '' ? (int)$salePrice : null,
                    'image'             => $imagePath ?: null,
                    'badge'             => $badge ?: null,
                    'is_featured'       => $isFeatured,
                ];

                foreach ($map as $col => $val) {
                    if (in_array($col, $cols, true)) {
                        $fields[] = $col;
                        $params[':' . $col] = $val;
                    }
                }

                $placeholders = array_map(fn($c) => ':' . $c, $fields);
                $sql = "INSERT INTO products (" . implode(',', $fields) . ") VALUES (" . implode(',', $placeholders) . ")";
                $pdo->prepare($sql)->execute($params);

                admin_flash('محصول با موفقیت اضافه شد.', 'success');
                header('Location: /admin/products.php');
                exit;
            } catch (Exception $e) {
                $errors[] = 'خطا در ذخیره: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'افزودن محصول';
include __DIR__ . '/_header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="admin-flash error">
        <?php foreach ($errors as $e): ?>
            <div>• <?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card">
    <?= admin_csrf_field() ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:26px">

        <!-- ───── ستون راست ───── -->
        <div>
            <h3 style="margin:0 0 16px;font-size:.95rem;font-weight:800">اطلاعات اصلی</h3>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">نام محصول *</label>
            <input type="text" name="title" required
                   value="<?= htmlspecialchars($_POST['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">نامک (slug)</label>
            <input type="text" name="slug"
                   value="<?= htmlspecialchars($_POST['slug'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="خالی بگذارید تا خودکار ساخته شود"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;direction:ltr;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">دسته‌بندی</label>
            <select name="category_id" style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;background:#fff;margin-bottom:16px;outline:none">
                <option value="0">— انتخاب کنید —</option>
                <?php foreach ($cats as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)($_POST['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['title'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">توضیح کوتاه</label>
            <textarea name="short_description" rows="2"
                      placeholder="یک خط توضیح برای کارت محصول"
                      style="width:100%;padding:10px 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;resize:vertical;margin-bottom:16px;outline:none"><?= htmlspecialchars($_POST['short_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">توضیحات کامل</label>
            <textarea name="description" rows="6"
                      style="width:100%;padding:10px 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;resize:vertical;outline:none"><?= htmlspecialchars($_POST['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <!-- ───── ستون چپ ───── -->
        <div>
            <h3 style="margin:0 0 16px;font-size:.95rem;font-weight:800">قیمت و موجودی</h3>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">قیمت (تومان) *</label>
            <input type="number" name="price" required
                   value="<?= (int)($_POST['price'] ?? '') ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;direction:ltr;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">قیمت با تخفیف</label>
            <input type="number" name="sale_price"
                   value="<?= htmlspecialchars($_POST['sale_price'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="خالی = بدون تخفیف"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;direction:ltr;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">موجودی</label>
            <input type="number" name="stock" min="0"
                   value="<?= (int)($_POST['stock'] ?? 0) ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;direction:ltr;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">برچسب (badge)</label>
            <input type="text" name="badge"
                   value="<?= htmlspecialchars($_POST['badge'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="جدید / پرفروش / ویژه"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">عکس محصول</label>
            <input type="file" name="image" accept="image/*" id="imgInput"
                   style="width:100%;padding:10px;border:1.5px dashed var(--ad-border);border-radius:10px;background:#fafafa;font-size:.82rem;margin-bottom:12px">
            <div id="imgPreview" style="margin-bottom:16px"></div>

            <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;margin-bottom:12px;cursor:pointer">
                <input type="checkbox" name="is_featured" value="1"
                       <?= !empty($_POST['is_featured']) ? 'checked' : '' ?>
                       style="width:18px;height:18px;accent-color:var(--ad-brand);margin:0">
                <span>نمایش در پرفروش‌ها</span>
            </label>

            <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;cursor:pointer">
                <input type="checkbox" name="status" value="1"
                       <?= !isset($_POST['title']) || !empty($_POST['status']) ? 'checked' : '' ?>
                       style="width:18px;height:18px;accent-color:var(--ad-brand);margin:0">
                <span>فعال (نمایش در سایت)</span>
            </label>
        </div>
    </div>

    <div style="margin-top:26px;padding-top:20px;border-top:1px solid var(--ad-border);display:flex;gap:10px">
        <button type="submit" class="btn btn-primary">💾 ذخیره محصول</button>
        <a href="/admin/products.php" class="btn btn-secondary">انصراف</a>
    </div>
</form>

<script>
document.getElementById('imgInput')?.addEventListener('change', function (e) {
    var preview = document.getElementById('imgPreview');
    preview.innerHTML = '';
    if (e.target.files && e.target.files[0]) {
        var reader = new FileReader();
        reader.onload = function (ev) {
            var img = document.createElement('img');
            img.src = ev.target.result;
            img.style.cssText = 'max-width:100%;max-height:180px;border-radius:10px;border:1px solid var(--ad-border);padding:6px;background:#fafafa';
            preview.appendChild(img);
        };
        reader.readAsDataURL(e.target.files[0]);
    }
});
</script>

<?php include __DIR__ . '/_footer.php'; ?>