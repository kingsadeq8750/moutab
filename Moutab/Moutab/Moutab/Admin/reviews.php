<?php
/**
 * admin/reviews.php
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

/* ─── حذف ─── */
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        try {
            $pdo->prepare("DELETE FROM reviews WHERE id = :id")->execute([':id' => $delId]);
            admin_flash('نظر حذف شد.', 'success');
        } catch (Exception $e) {
            admin_flash('خطا: ' . $e->getMessage(), 'error');
        }
    }
    header('Location: /admin/reviews.php');
    exit;
}

/* ─── تغییر وضعیت تأیید ─── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_verify()) {
    $rid = (int)($_POST['review_id'] ?? 0);
    $new = isset($_POST['approve']) ? 1 : 0;
    if ($rid > 0) {
        try {
            $pdo->prepare("UPDATE reviews SET is_approved = :a WHERE id = :id")
                ->execute([':a' => $new, ':id' => $rid]);
            admin_flash('وضعیت نظر به‌روزرسانی شد.', 'success');
        } catch (Exception $e) {}
    }
    header('Location: /admin/reviews.php');
    exit;
}

/* ─── لیست ─── */
$filter = $_GET['filter'] ?? '';
$where  = "1=1";
if ($filter === 'approved')   $where = "is_approved = 1";
if ($filter === 'pending')    $where = "is_approved = 0";

$reviews = [];
try {
    $reviews = $pdo->query("
        SELECT r.*, p.title AS product_title, p.slug AS product_slug
        FROM reviews r
        LEFT JOIN products p ON p.id = r.product_id
        WHERE $where
        ORDER BY r.id DESC
        LIMIT 50
    ")->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

$counts = ['all' => 0, 'approved' => 0, 'pending' => 0];
try {
    $counts['all']      = (int)$pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
    $counts['approved'] = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE is_approved = 1")->fetchColumn();
    $counts['pending']  = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE is_approved = 0")->fetchColumn();
} catch (Exception $e) {}

$pageTitle = 'نظرات مشتریان';
include __DIR__ . '/_header.php';
?>

<!-- فیلتر -->
<div class="card" style="padding:14px">
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="/admin/reviews.php" class="btn <?= $filter === '' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">
            همه (<?= $counts['all'] ?>)
        </a>
        <a href="/admin/reviews.php?filter=approved" class="btn <?= $filter === 'approved' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">
            تأیید شده (<?= $counts['approved'] ?>)
        </a>
        <a href="/admin/reviews.php?filter=pending" class="btn <?= $filter === 'pending' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">
            در انتظار تأیید (<?= $counts['pending'] ?>)
        </a>
    </div>
</div>

<!-- لیست -->
<div class="card">
    <h2 class="card-title">نظرات (<?= count($reviews) ?>)</h2>

    <?php if (empty($reviews)): ?>
        <div class="admin-empty" style="border:none;padding:40px">
            <div class="icon">💬</div>
            <p>نظری یافت نشد.</p>
        </div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:14px">
            <?php foreach ($reviews as $r):
                $stars = str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']);
                $initial = mb_substr(trim($r['customer_name'] ?? 'ک'), 0, 1, 'UTF-8');
            ?>
                <div style="padding:18px;border:1px solid var(--ad-border);border-radius:14px;background:#fafafa;position:relative">
                    <div style="display:flex;gap:14px;align-items:flex-start">

                        <div style="width:42px;height:42px;background:var(--ad-brand);color:#fff;border-radius:50%;display:grid;place-items:center;font-weight:800;flex-shrink:0">
                            <?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>
                        </div>

                        <div style="flex:1;min-width:0">
                            <div style="display:flex;justify-content:space-between;align-items:baseline;gap:10px;flex-wrap:wrap">
                                <div>
                                    <strong style="font-size:.95rem">
                                        <?= htmlspecialchars($r['customer_name'] ?? 'کاربر', ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                    <?php if (!empty($r['customer_title'])): ?>
                                        <span style="font-size:.74rem;color:var(--ad-muted);margin-right:6px">
                                            <?= htmlspecialchars($r['customer_title'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div style="display:flex;gap:6px;align-items:center">
                                    <span style="color:#f4b942;letter-spacing:1px;font-size:.9rem"><?= $stars ?></span>

                                    <?php if ((int)$r['is_approved'] === 1): ?>
                                        <span class="badge-status on" style="font-size:.68rem">تأیید شده</span>
                                    <?php else: ?>
                                        <span class="badge-status off" style="font-size:.68rem">در انتظار</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if (!empty($r['product_title'])): ?>
                                <div style="font-size:.75rem;color:var(--ad-muted);margin-top:4px">
                                    روی محصول:
                                    <a href="/product.php?slug=<?= urlencode($r['product_slug'] ?? '') ?>"
                                       target="_blank" style="color:var(--ad-brand);font-weight:600">
                                        <?= htmlspecialchars($r['product_title'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </div>
                            <?php endif; ?>

                            <p style="margin:10px 0 0;font-size:.88rem;line-height:1.8;color:var(--ad-text)">
                                <?= htmlspecialchars($r['comment'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <div style="display:flex;gap:8px;margin-top:14px;padding-top:12px;border-top:1px dashed var(--ad-border)">
                                <form method="post" style="display:inline">
                                    <?= admin_csrf_field() ?>
                                    <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                                    <?php if ((int)$r['is_approved'] === 1): ?>
                                        <button type="submit" class="btn btn-secondary btn-sm">لغو تأیید</button>
                                    <?php else: ?>
                                        <button type="submit" name="approve" value="1" class="btn btn-primary btn-sm">تأیید</button>
                                    <?php endif; ?>
                                </form>

                                <a href="?delete=<?= (int)$r['id'] ?>"
                                   onclick="return confirm('این نظر حذف شود؟')"
                                   class="btn btn-danger btn-sm">حذف</a>

                                <span style="margin-right:auto;font-size:.72rem;color:var(--ad-muted);align-self:center">
                                    <?= htmlspecialchars(date('Y/m/d H:i', strtotime($r['created_at'] ?? 'now')), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>