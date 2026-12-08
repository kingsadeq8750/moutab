<?php
/**
 * admin/slides.php
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$slides = [];
try {
    $slides = $pdo->query("SELECT * FROM slides ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$pageTitle = 'مدیریت اسلایدر';
$topbarAction = '<a href="/admin/slide-add.php" class="btn btn-primary">+ اسلاید جدید</a>';
include __DIR__ . '/_header.php';
?>

<div class="card">
    <h2 class="card-title" style="display:flex;justify-content:space-between;align-items:center">
        <span>اسلایدها (<?= count($slides) ?>)</span>
    </h2>

    <?php if (empty($slides)): ?>
        <div class="admin-empty" style="border:none;padding:40px">
            <div class="icon">🎞️</div>
            <p>هنوز اسلایدی نساخته‌اید.</p>
            <a href="/admin/slide-add.php" class="btn btn-primary">+ ساخت اولین اسلاید</a>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width:60px">ترتیب</th>
                        <th style="width:110px">بنر</th>
                        <th style="width:80px">بندانگشتی</th>
                        <th>عنوان</th>
                        <th>برچسب</th>
                        <th>وضعیت</th>
                        <th style="width:160px">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($slides as $s):
                        $imgOk   = !empty($s['image']) && file_exists(__DIR__ . '/../' . $s['image']);
                        $thumbOk = !empty($s['thumb_image']) && file_exists(__DIR__ . '/../' . $s['thumb_image']);
                    ?>
                        <tr>
                            <td style="text-align:center"><strong><?= (int)$s['sort_order'] ?></strong></td>
                            <td>
                                <?php if ($imgOk): ?>
                                    <img src="/<?= htmlspecialchars(ltrim($s['image'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                                         style="width:100px;height:58px;object-fit:cover;border-radius:8px;display:block">
                                <?php else: ?>
                                    <div class="no-img" style="width:100px;height:58px">بدون بنر</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($thumbOk): ?>
                                    <img src="/<?= htmlspecialchars(ltrim($s['thumb_image'], '/'), ENT_QUOTES, 'UTF-8') ?>"
                                         style="width:52px;height:52px;object-fit:contain;background:#fafafa;padding:4px;border-radius:8px;display:block">
                                <?php else: ?>
                                    <span style="color:#bbb;font-size:.75rem">—</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-weight:700"><?= htmlspecialchars($s['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if (!empty($s['badge'])): ?>
                                    <span style="background:#f3e5ec;color:#b32a65;padding:2px 10px 3px;border-radius:999px;font-size:.72rem;font-weight:700">
                                        <?= htmlspecialchars($s['badge'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php else: ?><span style="color:#bbb">—</span><?php endif; ?>
                            </td>
                            <td>
                                <span class="badge-status <?= (int)$s['status'] === 1 ? 'on' : 'off' ?>">
                                    <?= (int)$s['status'] === 1 ? 'فعال' : 'غیرفعال' ?>
                                </span>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px">
                                    <a href="/admin/slide-edit.php?id=<?= (int)$s['id'] ?>" class="btn btn-secondary btn-sm">ویرایش</a>
                                    <a href="/admin/slide-delete.php?id=<?= (int)$s['id'] ?>"
                                       onclick="return confirm('این اسلاید حذف شود؟')"
                                       class="btn btn-danger btn-sm">حذف</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>