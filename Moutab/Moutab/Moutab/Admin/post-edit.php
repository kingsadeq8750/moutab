<?php
/**
 * admin/post-edit.php
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /admin/posts.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$post = $stmt->fetch();
if (!$post) { header('Location: /admin/posts.php'); exit; }

$errors = [];

$cats = [];
try {
    $cats = $pdo->query("SELECT id, title FROM post_categories WHERE status = 1 ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_verify()) {
        $errors[] = 'نشست منقضی شده.';
    } else {
        $title      = trim($_POST['title'] ?? '');
        $slug       = trim($_POST['slug'] ?? '');
        $excerpt    = trim($_POST['excerpt'] ?? '');
        $content    = trim($_POST['content'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $status     = isset($_POST['status']) ? 1 : 0;
        $coverPath  = $post['cover'] ?? '';

        if ($title === '')   $errors[] = 'عنوان الزامی است.';
        if ($content === '') $errors[] = 'محتوا الزامی است.';

        if ($slug === '') {
            $slug = preg_replace('/[^a-zA-Z0-9\-_]+/', '-', $title);
            $slug = trim($slug, '-') ?: 'post-' . $id;
        }

        $stmt = $pdo->prepare("SELECT id FROM posts WHERE slug = :s AND id != :id LIMIT 1");
        $stmt->execute([':s' => $slug, ':id' => $id]);
        if ($stmt->fetch()) $slug .= '-' . time();

        /* Cover */
        $uploadDir = __DIR__ . '/../assets/images/posts/';
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

        if (!empty($_FILES['cover']['name'])) {
            $allowed = ['jpg','jpeg','png','webp','gif'];
            $ext = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));

            if (in_array($ext, $allowed) && $_FILES['cover']['size'] <= 3 * 1024 * 1024) {
                $fn = 'post-' . time() . '-' . rand(1000, 9999) . '.' . $ext;
                if (move_uploaded_file($_FILES['cover']['tmp_name'], $uploadDir . $fn)) {
                    if (!empty($post['cover']) && file_exists(__DIR__ . '/../' . $post['cover'])) {
                        @unlink(__DIR__ . '/../' . $post['cover']);
                    }
                    $coverPath = 'assets/images/posts/' . $fn;
                }
            }
        }

        if (empty($errors)) {
            try {
                $cols = $pdo->query("SHOW COLUMNS FROM posts")->fetchAll(PDO::FETCH_COLUMN, 0);

                $set = "title = :title, slug = :slug, content = :content, status = :status";
                $params = [
                    ':title' => $title, ':slug' => $slug,
                    ':content' => $content, ':status' => $status, ':id' => $id,
                ];

                $map = [
                    'excerpt'     => $excerpt ?: null,
                    'cover'       => $coverPath ?: null,
                    'category_id' => $categoryId > 0 ? $categoryId : null,
                    'is_featured' => $isFeatured,
                ];

                foreach ($map as $col => $val) {
                    if (in_array($col, $cols, true)) {
                        $set .= ", $col = :$col";
                        $params[":$col"] = $val;
                    }
                }

                $pdo->prepare("UPDATE posts SET $set WHERE id = :id")->execute($params);

                admin_flash('پست ذخیره شد.', 'success');
                header('Location: /admin/posts.php');
                exit;
            } catch (Exception $e) {
                $errors[] = 'خطا در ذخیره: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'ویرایش: ' . $post['title'];
$topbarAction = '<a href="/admin/posts.php" class="btn btn-secondary">← بازگشت</a>';
include __DIR__ . '/_header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="admin-flash error">
        <?php foreach ($errors as $e): ?><div>• <?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card">
    <?= admin_csrf_field() ?>

    <div style="display:grid;grid-template-columns:1fr 320px;gap:26px">

        <div>
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">عنوان پست *</label>
            <input type="text" name="title" required value="<?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">نامک (slug)</label>
            <input type="text" name="slug" dir="ltr" value="<?= htmlspecialchars($post['slug'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">خلاصه</label>
            <textarea name="excerpt" rows="2"
                      style="width:100%;padding:10px 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;resize:vertical;margin-bottom:16px;outline:none"><?= htmlspecialchars($post['excerpt'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">محتوای پست *</label>
            <textarea name="content" rows="16" required
                      style="width:100%;padding:10px 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;resize:vertical;line-height:1.9;outline:none"><?= htmlspecialchars($post['content'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div>
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">دسته</label>
            <select name="category_id" style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;background:#fff;margin-bottom:16px;outline:none">
                <option value="0">— انتخاب کنید —</option>
                <?php foreach ($cats as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)$post['category_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['title'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">کاور فعلی</label>
            <?php if (!empty($post['cover']) && file_exists(__DIR__ . '/../' . $post['cover'])): ?>
                <img src="/<?= htmlspecialchars(ltrim($post['cover'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                     style="width:100%;max-height:140px;object-fit:cover;border-radius:10px;border:1px solid var(--ad-border);margin-bottom:10px;display:block">
            <?php else: ?>
                <div style="width:100%;height:100px;background:#f0f0f0;border-radius:10px;display:grid;place-items:center;color:#bbb;font-size:.75rem;margin-bottom:10px">بدون کاور</div>
            <?php endif; ?>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">کاور جدید</label>
            <input type="file" name="cover" accept="image/*" id="coverInput"
                   style="width:100%;padding:10px;border:1.5px dashed var(--ad-border);border-radius:10px;background:#fafafa;font-size:.82rem;margin-bottom:10px">
            <div id="coverPreview" style="margin-bottom:16px"></div>

            <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;margin-bottom:12px;cursor:pointer">
                <input type="checkbox" name="is_featured" value="1"
                       <?= (int)($post['is_featured'] ?? 0) === 1 ? 'checked' : '' ?>
                       style="width:18px;height:18px;accent-color:var(--ad-brand);margin:0">
                <span>پست ویژه</span>
            </label>

            <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;cursor:pointer">
                <input type="checkbox" name="status" value="1"
                       <?= (int)$post['status'] === 1 ? 'checked' : '' ?>
                       style="width:18px;height:18px;accent-color:var(--ad-brand);margin:0">
                <span>انتشار پست</span>
            </label>

            <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--ad-border);font-size:.78rem;color:var(--ad-muted)">
                <div style="display:flex;justify-content:space-between;margin-bottom:6px">
                    <span>بازدید:</span>
                    <strong><?= number_format((int)($post['views'] ?? 0)) ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between">
                    <span>تاریخ:</span>
                    <strong><?= htmlspecialchars(date('Y/m/d', strtotime($post['published_at'] ?? 'now')), ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
            </div>
        </div>
    </div>

    <div style="margin-top:26px;padding-top:20px;border-top:1px solid var(--ad-border);display:flex;gap:10px">
        <button type="submit" class="btn btn-primary">💾 ذخیره تغییرات</button>
        <a href="/admin/posts.php" class="btn btn-secondary">انصراف</a>
        <a href="/blog-post.php?slug=<?= urlencode($post['slug']) ?>" target="_blank"
           class="btn btn-secondary" style="margin-right:auto">👁 مشاهده در سایت</a>
    </div>
</form>

<script>
document.getElementById('coverInput')?.addEventListener('change', function (e) {
    var preview = document.getElementById('coverPreview');
    preview.innerHTML = '';
    if (e.target.files && e.target.files[0]) {
        var reader = new FileReader();
        reader.onload = function (ev) {
            var img = document.createElement('img');
            img.src = ev.target.result;
            img.style.cssText = 'max-width:100%;max-height:140px;border-radius:10px;border:1px solid var(--ad-border);padding:4px;background:#fafafa';
            preview.appendChild(img);
        };
        reader.readAsDataURL(e.target.files[0]);
    }
});
</script>

<?php include __DIR__ . '/_footer.php'; ?>