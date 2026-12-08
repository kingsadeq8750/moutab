<?php
/**
 * admin/coupon-edit.php — ویرایش کد تخفیف
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: /admin/coupons.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$coupon = $stmt->fetch();
if (!$coupon) { header('Location: /admin/coupons.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_verify()) {
        $errors[] = 'نشست منقضی شده.';
    } else {
        $code        = strtoupper(trim($_POST['code'] ?? ''));
        $description = trim($_POST['description'] ?? '');
        $type        = $_POST['type'] ?? 'percent';
        $value       = (int)($_POST['value'] ?? 0);
        $minAmount   = (int)($_POST['min_amount'] ?? 0);
        $maxDiscount = (int)($_POST['max_discount'] ?? 0);
        $usageLimit  = (int)($_POST['usage_limit'] ?? 0);
        $perUser     = (int)($_POST['usage_limit_per_user'] ?? 1);
        $expiresAt   = trim($_POST['expires_at'] ?? '');
        $isActive    = isset($_POST['is_active']) ? 1 : 0;

        if ($code === '') $errors[] = 'کد تخفیف الزامی است.';
        elseif (!preg_match('/^[A-Z0-9_-]{3,30}$/', $code)) $errors[] = 'فرمت کد نامعتبر است.';
        if ($value <= 0) $errors[] = 'مقدار تخفیف باید بیشتر از صفر باشد.';
        if ($type === 'percent' && $value > 100) $errors[] = 'درصد نمی‌تواند بیش از ۱۰۰ باشد.';

        /* یکتایی */
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM coupons WHERE code = :c AND id != :id LIMIT 1");
            $stmt->execute([':c' => $code, ':id' => $id]);
            if ($stmt->fetch()) $errors[] = 'این کد قبلاً استفاده شده است.';
        }

        /* تاریخ */
        $expiresSql = null;
        if ($expiresAt !== '' && empty($errors)) {
            $expiresAt = str_replace('/', '-', $expiresAt);
            $ts = strtotime($expiresAt);
            if ($ts === false) $errors[] = 'تاریخ معتبر نیست.';
            else $expiresSql = date('Y-m-d H:i:s', $ts);
        }

        if (empty($errors)) {
            try {
                $pdo->prepare("
                    UPDATE coupons SET
                        code = :code, description = :desc, type = :type,
                        value = :val, min_amount = :min, max_discount = :max,
                        usage_limit = :limit, usage_limit_per_user = :peruser,
                        expires_at = :exp, is_active = :active
                    WHERE id = :id
                ")->execute([
                    ':code'    => $code,
                    ':desc'    => $description ?: null,
                    ':type'    => $type,
                    ':val'     => $value,
                    ':min'     => $minAmount,
                    ':max'     => $maxDiscount,
                    ':limit'   => $usageLimit,
                    ':peruser' => $perUser,
                    ':exp'     => $expiresSql,
                    ':active'  => $isActive,
                    ':id'      => $id,
                ]);

                admin_flash('کد تخفیف ذخیره شد.', 'success');
                header('Location: /admin/coupons.php');
                exit;
            } catch (Exception $e) {
                $errors[] = 'خطا: ' . $e->getMessage();
            }
        }
    }
}

/* مقدار نمایشی برای تاریخ */
$expiresValue = '';
if (!empty($coupon['expires_at'])) {
    $expiresValue = date('Y/m/d', strtotime($coupon['expires_at']));
}

$pageTitle = 'ویرایش کد: ' . $coupon['code'];
$topbarAction = '<a href="/admin/coupons.php" class="btn btn-secondary">← بازگشت</a>';
include __DIR__ . '/_header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="admin-flash error">
        <?php foreach ($errors as $e): ?>
            <div>• <?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" class="card">
    <?= admin_csrf_field() ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:26px">

        <!-- ستون راست -->
        <div>
            <h3 style="margin:0 0 16px;font-size:.95rem;font-weight:800">اطلاعات کد</h3>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">کد تخفیف *</label>
            <input type="text" name="code" required
                   value="<?= htmlspecialchars($coupon['code'], ENT_QUOTES, 'UTF-8') ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:ui-monospace,monospace;font-size:.9rem;direction:ltr;text-transform:uppercase;letter-spacing:1px;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">توضیح</label>
            <input type="text" name="description"
                   value="<?= htmlspecialchars($coupon['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">نوع *</label>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:16px">
                <label style="display:flex;align-items:center;gap:8px;padding:12px 14px;border:1.5px solid var(--ad-border);border-radius:10px;cursor:pointer;font-size:.86rem;font-weight:600">
                    <input type="radio" name="type" value="percent"
                           <?= $coupon['type'] === 'percent' ? 'checked' : '' ?>
                           style="accent-color:var(--ad-brand);margin:0">
                    <span>درصدی</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;padding:12px 14px;border:1.5px solid var(--ad-border);border-radius:10px;cursor:pointer;font-size:.86rem;font-weight:600">
                    <input type="radio" name="type" value="fixed"
                           <?= $coupon['type'] === 'fixed' ? 'checked' : '' ?>
                           style="accent-color:var(--ad-brand);margin:0">
                    <span>مبلغ ثابت</span>
                </label>
            </div>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">مقدار تخفیف *</label>
            <input type="number" name="value" required min="1"
                   value="<?= (int)$coupon['value'] ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.9rem;direction:ltr;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">حداقل مبلغ سبد</label>
            <input type="number" name="min_amount" min="0"
                   value="<?= (int)$coupon['min_amount'] ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.9rem;direction:ltr;margin-bottom:16px;outline:none">
        </div>

        <!-- ستون چپ -->
        <div>
            <h3 style="margin:0 0 16px;font-size:.95rem;font-weight:800">محدودیت‌ها</h3>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">سقف تخفیف</label>
            <input type="number" name="max_discount" min="0"
                   value="<?= (int)$coupon['max_discount'] ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.9rem;direction:ltr;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">کل ظرفیت استفاده</label>
            <input type="number" name="usage_limit" min="0"
                   value="<?= (int)$coupon['usage_limit'] ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.9rem;direction:ltr;margin-bottom:16px;outline:none">
            <div style="font-size:.72rem;color:var(--ad-muted);margin-top:-12px;margin-bottom:16px">
                تا کنون <strong><?= (int)$coupon['used_count'] ?></strong> بار استفاده شده
            </div>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">حداکثر هر کاربر</label>
            <input type="number" name="usage_limit_per_user" min="1"
                   value="<?= (int)$coupon['usage_limit_per_user'] ?>"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.9rem;direction:ltr;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">تاریخ انقضا</label>
            <input type="text" name="expires_at"
                   value="<?= htmlspecialchars($expiresValue, ENT_QUOTES, 'UTF-8') ?>"
                   dir="ltr" placeholder="1404/12/29"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.9rem;margin-bottom:16px;outline:none">

            <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;cursor:pointer;padding:10px;background:#f0fdf5;border-radius:10px">
                <input type="checkbox" name="is_active" value="1"
                       <?= (int)$coupon['is_active'] === 1 ? 'checked' : '' ?>
                       style="width:18px;height:18px;accent-color:var(--ad-brand);margin:0">
                <span style="font-weight:700;color:#1a7a3f">فعال باشد</span>
            </label>
        </div>
    </div>

    <div style="margin-top:26px;padding-top:20px;border-top:1px solid var(--ad-border);display:flex;gap:10px">
        <button type="submit" class="btn btn-primary">💾 ذخیره تغییرات</button>
        <a href="/admin/coupons.php" class="btn btn-secondary">انصراف</a>
    </div>
</form>

<?php include __DIR__ . '/_footer.php'; ?>