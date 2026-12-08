<?php
/**
 * admin/products.php — لیست محصولات
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

/* ─────── فیلترها ─────── */
$search   = trim($_GET['q']     ?? '');
$catId    = (int)($_GET['cat']  ?? 0);
$status   = $_GET['status']     ?? '';
$sort     = $_GET['sort']       ?? 'newest';
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 15;

/* ─────── ساخت Query ─────── */
$where  = ["1=1"];
$params = [];

if ($search !== '') {
    $where[] = "(p.title LIKE :q OR p.slug LIKE :q2)";
    $params[':q']  = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}
if ($catId > 0) {
    $where[] = "p.category_id = :cid";
    $params[':cid'] = $catId;
}
if ($status === '1' || $status === '0') {
    $where[] = "p.status = :st";
    $params[':st'] = (int)$status;
}

$orderBy = 'p.id DESC';
if ($sort === 'cheapest')    $orderBy = 'COALESCE(NULLIF(p.sale_price,0), p.price) ASC';
if ($sort === 'expensive')   $orderBy = 'COALESCE(NULLIF(p.sale_price,0), p.price) DESC';
if ($sort === 'name')        $orderBy = 'p.title ASC';

$whereSql = implode(' AND ', $where);

/* ─────── شمارش ─────── */
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

/* ─────── لیست ─────── */
$sql = "SELECT p.*, c.title AS cat_title
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE $whereSql
        ORDER BY $orderBy
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

/* ─────── دسته‌ها ─────── */
$cats = [];
try {
    $cats = $pdo->query("SELECT id, title FROM categories WHERE status = 1 ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

/* ─────── helper ─────── */
function adm_url(array $override = []) {
    $params = array_merge($_GET, $override);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null && $v !== 0 && $v !== '0');
    return '/admin/products.php' . ($params ? '?' . http_build_query($params) : '');
}

$pageTitle = 'مدیریت محصولات';
$topbarAction = '<a href="/admin/product-add.php" class="btn btn-primary">+ محصول جدید</a>';

include __DIR__ . '/_header.php';
?>

<!-- ═══════════ فیلترها ═══════════ -->
<form method="get" class="card" style="padding:16px">
    <div style="display:grid;grid-template-columns:1fr auto auto auto auto;gap:10px;align-items:center">
        <input type="text" name="q" placeholder="جستجو در نام یا اسلاگ..."
               value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
               style="height:42px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;outline:none">

        <select name="cat" style="height:42px;padding:0 12px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;background:#fff">
            <option value="">همه دسته‌ها</option>
            <?php foreach ($cats as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $catId === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['title'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="status" style="height:42px;padding:0 12px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;background:#fff">
            <option value="">همه وضعیت‌ها</option>
            <option value="1" <?= $status === '1' ? 'selected' : '' ?>>فعال</option>
            <option value="0" <?= $status === '0' ? 'selected' : '' ?>>غیرفعال</option>
        </select>

        <select name="sort" style="height:42px;padding:0 12px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.86rem;background:#fff">
            <option value="newest"    <?= $sort === 'newest'    ? 'selected' : '' ?>>جدیدترین</option>
            <option value="cheapest"  <?= $sort === 'cheapest'  ? 'selected' : '' ?>>ارزان‌ترین</option>
            <option value="expensive" <?= $sort === 'expensive' ? 'selected' : '' ?>>گران‌ترین</option>
            <option value="name"      <?= $sort === 'name'      ? 'selected' : '' ?>>نام (A-Z)</option>
        </select>

        <button type="submit" class="btn btn-primary" style="height:42px">اعمال</button>
    </div>

    <?php if ($search !== '' || $catId > 0 || $status !== ''): ?>
        <div style="margin-top:10px">
            <a href="/admin/products.php" style="font-size:.8rem;color:var(--ad-muted)">✕ حذف فیلترها</a>
        </div>
    <?php endif; ?>
</form>

<!-- ═══════════ جدول ═══════════ -->
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:16px">
        <h2 class="card-title" style="margin:0;padding:0;border:none">
            <?= number_format($total) ?> محصول
        </h2>
        <span style="font-size:.8rem;color:var(--ad-muted)">صفحه <?= $page ?> از <?= $pages ?></span>
    </div>

    <?php if (empty($products)): ?>
        <div class="admin-empty" style="border:none;padding:40px">
            <div class="icon">📦</div>
            <p>محصولی یافت نشد.</p>
            <a href="/admin/product-add.php" class="btn btn-primary">+ افزودن محصول</a>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width:60px">#</th>
                        <th style="width:80px">تصویر</th>
                        <th>نام محصول</th>
                        <th>دسته</th>
                        <th>قیمت</th>
                        <th>موجودی</th>
                        <th>وضعیت</th>
                        <th style="width:180px">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p):
                        $img = !empty($p['image']) && file_exists(__DIR__ . '/../' . $p['image']);
                        $hasSale = !empty($p['sale_price']) && (int)$p['sale_price'] < (int)$p['price'];
                    ?>
                        <tr>
                            <td style="color:var(--ad-muted)"><?= (int)$p['id'] ?></td>

                            <td>
                                <?php if ($img): ?>
                                    <img class="thumb" src="/<?= htmlspecialchars(ltrim($p['image'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="">
                                <?php else: ?>
                                    <div class="no-img">—</div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div style="font-weight:700"><?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div style="font-size:.72rem;color:var(--ad-muted);direction:ltr">
                                    <?= htmlspecialchars($p['slug'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </td>

                            <td style="font-size:.82rem;color:var(--ad-muted)">
                                <?= htmlspecialchars($p['cat_title'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?php if ($hasSale): ?>
                                    <strong style="color:var(--ad-brand)"><?= number_format((int)$p['sale_price']) ?></strong>
                                    <del style="color:#999;font-size:.72rem;display:block">
                                        <?= number_format((int)$p['price']) ?>
                                    </del>
                                <?php else: ?>
                                    <strong><?= number_format((int)$p['price']) ?></strong>
                                <?php endif; ?>
                                <span style="color:var(--ad-muted);font-size:.7rem">تومان</span>
                            </td>

                            <td>
                                <?php if ((int)$p['stock'] > 0): ?>
                                    <span style="color:#1a7a3f;font-weight:700"><?= (int)$p['stock'] ?></span>
                                <?php else: ?>
                                    <span style="color:#c0392b;font-weight:700">ناموجود</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge-status <?= (int)$p['status'] === 1 ? 'on' : 'off' ?>">
                                    <?= (int)$p['status'] === 1 ? 'فعال' : 'غیرفعال' ?>
                                </span>
                            </td>

                            <td>
                                <div style="display:flex;gap:6px">
                                    <a href="/product.php?slug=<?= urlencode($p['slug']) ?>" target="_blank"
                                       class="btn btn-secondary btn-sm" title="مشاهده در فروشگاه">👁</a>
                                    <a href="/admin/product-edit.php?id=<?= (int)$p['id'] ?>"
                                       class="btn btn-secondary btn-sm">ویرایش</a>
                                    <a href="/admin/product-delete.php?id=<?= (int)$p['id'] ?>"
                                       onclick="return confirm('«<?= htmlspecialchars($p['title'], ENT_QUOTES, 'UTF-8') ?>» حذف شود؟')"
                                       class="btn btn-danger btn-sm">حذف</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav style="display:flex;justify-content:center;gap:6px;margin-top:20px;flex-wrap:wrap">
                <?php if ($page > 1): ?>
                    <a href="<?= htmlspecialchars(adm_url(['page' => $page - 1]), ENT_QUOTES, 'UTF-8') ?>"
                       class="btn btn-secondary btn-sm">‹ قبلی</a>
                <?php endif; ?>

                <?php
                    $start = max(1, $page - 2);
                    $end   = min($pages, $page + 2);
                    if ($start > 1) {
                        echo '<a class="btn btn-secondary btn-sm" href="' . htmlspecialchars(adm_url(['page'=>1])) . '">1</a>';
                        if ($start > 2) echo '<span style="padding:0 4px;color:var(--ad-muted)">…</span>';
                    }
                    for ($i = $start; $i <= $end; $i++) {
                        $active = $i === $page;
                        $style  = $active ? 'background:var(--ad-brand);color:#fff;border-color:var(--ad-brand)' : '';
                        echo '<a class="btn btn-secondary btn-sm" style="' . $style . '" href="' .
                             htmlspecialchars(adm_url(['page'=>$i])) . '">' . $i . '</a>';
                    }
                    if ($end < $pages) {
                        if ($end < $pages - 1) echo '<span style="padding:0 4px;color:var(--ad-muted)">…</span>';
                        echo '<a class="btn btn-secondary btn-sm" href="' . htmlspecialchars(adm_url(['page'=>$pages])) . '">' . $pages . '</a>';
                    }
                ?>

                <?php if ($page < $pages): ?>
                    <a href="<?= htmlspecialchars(adm_url(['page' => $page + 1]), ENT_QUOTES, 'UTF-8') ?>"
                       class="btn btn-secondary btn-sm">بعدی ›</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/_footer.php'; ?>