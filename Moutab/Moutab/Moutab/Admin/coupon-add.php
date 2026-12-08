<?php
/**
 * admin/coupon-add.php — افزودن کد تخفیف
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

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

        /* Validation */
        if ($code === '') {
            $errors[] = 'کد تخفیف الزامی است.';
        } elseif (!preg_match('/^[A-Z0-9_-]{3,30}$/', $code)) {
            $errors[] = 'کد فقط می‌تواند شامل حروف انگلیسی، اعداد، خط تیره و _ باشد (۳ تا ۳۰ کاراکتر).';
        }

        if (!in_array($type, ['percent', 'fixed'], true)) {
            $type = 'percent';
        }

        if ($value <= 0) {
            $errors[] = 'مقدار تخفیف باید بزرگ‌تر از صفر باشد.';
        }

        if ($type === 'percent' && $value > 100) {
            $errors[] = 'درصد تخفیف نمی‌تواند بیشتر از ۱۰۰ باشد.';
        }

        /* یکتایی کد */
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM coupons WHERE code = :c LIMIT 1");
            $stmt->execute([':c' => $code]);
            if ($stmt->fetch()) {
                $errors[] = 'این کد تخفیف قبلاً ساخته شده است.';
            }
        }

        /* تبدیل تاریخ انقضا */
        $expiresSql = null;
        if ($expiresAt !== '' && empty($errors)) {
            /* تبدیل از Y/m/d به Y-m-d */
            $expiresAt = str_replace('/', '-', $expiresAt);
            $ts = strtotime($expiresAt);
            if ($ts === false) {
                $errors[] = 'تاریخ انقضا معتبر نیست.';
            } else {
                $expiresSql = date('Y-m-d H:i:s', $ts);
            }
        }

        /* ذخیره */
        if (empty($errors)) {
            try {
                $pdo->prepare("
                    INSERT INTO coupons
                        (code, description, type, value, min_amount, max_discount,
                         usage_limit, usage_limit_per_user, expires_at, is_active)
                    VALUES
                        (:code, :desc, :type, :val, :min, :max,
                         :limit, :peruser, :exp, :active)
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
                ]);

                admin_flash('کد تخفیف با موفقیت اضافه شد.', 'success');
                header('Location: /admin/coupons.php');
                exit;
            } catch (Exception $e) {
                $errors[] = 'خطا در ذخیره: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'افزودن کد تخفیف';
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

        <!-- ─── ستون راست: اطلاعات اصلی ─── -->
        <div>
            <h3 style="margin:0 0 16px;font-size:.95rem;font-weight:800">اطلاعات کد</h3>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">
                کد تخفیف * <span style="color:var(--ad-muted);font-weight:400;font-size:.75rem">(حروف انگلیسی بزرگ)</span>
            </label>
            <input type="text" name="code" required
                   value="<?= htmlspecialchars($_POST['code'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="SUMMER2025"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:ui-monospace,monospace;font-size:.9rem;direction:ltr;text-transform:uppercase;letter-spacing:1px;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">توضیح (اختیاری)</label>
            <input type="text" name="description"
                   value="<?= htmlspecialchars($_POST['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="مثلاً: تخفیف ویژه تابستان"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.88rem;margin-bottom:16px;outline:none">

            <!-- نوع تخفیف -->
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">نوع تخفیف *</label>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:16px">
                <label style="display:flex;align-items:center;gap:8px;padding:12px 14px;border:1.5px solid var(--ad-border);border-radius:10px;cursor:pointer;font-size:.86rem;font-weight:600"
                       id="typePercentLabel">
                    <input type="radio" name="type" value="percent"
                           <?= (($_POST['type'] ?? 'percent') === 'percent') ? 'checked' : '' ?>
                           style="accent-color:var(--ad-brand);margin:0"
                           onchange="updateTypeUI()">
                    <span>درصدی (٪)</span>
                </label>
                <label style="display:flex;align-items:center;gap:8px;padding:12px 14px;border:1.5px solid var(--ad-border);border-radius:10px;cursor:pointer;font-size:.86rem;font-weight:600"
                       id="typeFixedLabel">
                    <input type="radio" name="type" value="fixed"
                           <?= (($_POST['type'] ?? '') === 'fixed') ? 'checked' : '' ?>
                           style="accent-color:var(--ad-brand);margin:0"
                           onchange="updateTypeUI()">
                    <span>مبلغ ثابت (تومان)</span>
                </label>
            </div>

            <!-- مقدار -->
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">
                <span id="valueLabelText">مقدار تخفیف (درصد) *</span>
            </label>
            <input type="number" name="value" required min="1"
                   id="valueInput"
                   value="<?= (int)($_POST['value'] ?? '') ?>"
                   placeholder="10"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.9rem;direction:ltr;margin-bottom:16px;outline:none">

            <!-- حداقل مبلغ -->
            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">
                حداقل مبلغ سبد (تومان) <span style="color:var(--ad-muted);font-weight:400;font-size:.75rem">(0 = بدون حداقل)</span>
            </label>
            <input type="number" name="min_amount" min="0"
                   value="<?= (int)($_POST['min_amount'] ?? 0) ?>"
                   placeholder="0"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.9rem;direction:ltr;margin-bottom:16px;outline:none">
        </div>

        <!-- ─── ستون چپ: محدودیت‌ها ─── -->
        <div>
            <h3 style="margin:0 0 16px;font-size:.95rem;font-weight:800">محدودیت‌ها</h3>

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">
                سقف تخفیف (تومان) <span style="color:var(--ad-muted);font-weight:400;font-size:.75rem">(0 = بی‌نهایت)</span>
            </label>
            <input type="number" name="max_discount" min="0"
                   value="<?= (int)($_POST['max_discount'] ?? 0) ?>"
                   placeholder="0"
                   id="maxDiscountInput"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.9rem;direction:ltr;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">
                کل ظرفیت استفاده <span style="color:var(--ad-muted);font-weight:400;font-size:.75rem">(0 = بی‌نهایت)</span>
            </label>
            <input type="number" name="usage_limit" min="0"
                   value="<?= (int)($_POST['usage_limit'] ?? 0) ?>"
                   placeholder="0"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.9rem;direction:ltr;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">
                حداکثر استفاده هر کاربر
            </label>
            <input type="number" name="usage_limit_per_user" min="1"
                   value="<?= (int)($_POST['usage_limit_per_user'] ?? 1) ?>"
                   placeholder="1"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.9rem;direction:ltr;margin-bottom:16px;outline:none">

            <label style="display:block;margin-bottom:6px;font-size:.84rem;font-weight:700">
                تاریخ انقضا <span style="color:var(--ad-muted);font-weight:400;font-size:.75rem">(اختیاری)</span>
            </label>
            <input type="text" name="expires_at"
                   value="<?= htmlspecialchars($_POST['expires_at'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="1404/12/29"
                   dir="ltr"
                   style="width:100%;height:44px;padding:0 14px;border:1.5px solid var(--ad-border);border-radius:10px;font-family:inherit;font-size:.9rem;margin-bottom:16px;outline:none">
            <div style="font-size:.72rem;color:var(--ad-muted);margin-top:-12px;margin-bottom:16px">
                فرمت: YYYY/MM/DD — خالی بگذارید تا بدون انقضا باشد
            </div>

            <label style="display:flex;align-items:center;gap:8px;font-size:.86rem;cursor:pointer;padding:10px;background:#f0fdf5;border-radius:10px">
                <input type="checkbox" name="is_active" value="1"
                       <?= !isset($_POST['code']) || !empty($_POST['is_active']) ? 'checked' : '' ?>
                       style="width:18px;height:18px;accent-color:var(--ad-brand);margin:0">
                <span style="font-weight:700;color:#1a7a3f">فعال باشد</span>
            </label>
        </div>
    </div>

    <div style="margin-top:26px;padding-top:20px;border-top:1px solid var(--ad-border);display:flex;gap:10px">
        <button type="submit" class="btn btn-primary">💾 ذخیره کد تخفیف</button>
        <a href="/admin/coupons.php" class="btn btn-secondary">انصراف</a>
    </div>
</form>

<script>
function updateTypeUI() {
    var type = document.querySelector('input[name="type"]:checked').value;
    var label = document.getElementById('valueLabelText');
    var maxInput = document.getElementById('maxDiscountInput');
    var maxWrap = maxInput.closest('label') || maxInput.previousElementSibling;

    if (type === 'percent') {
        label.textContent = 'مقدار تخفیف (درصد) *';
        maxInput.parentElement.style.opacity = '1';
        maxInput.disabled = false;
    } else {
        label.textContent = 'مقدار تخفیف (تومان) *';
        maxInput.parentElement.style.opacity = '.5';
        maxInput.disabled = true;
    }
}
document.addEventListener('DOMContentLoaded', function () {
    updateTypeUI();
    document.querySelectorAll('input[name="type"]').forEach(function (r) {
        r.addEventListener('change', updateTypeUI);
    });

    /* uppercase خودکار کد */
    var codeInput = document.querySelector('input[name="code"]');
    if (codeInput) {
        codeInput.addEventListener('input', function () {
            codeInput.value = codeInput.value.toUpperCase().replace(/[^A-Z0-9_-]/g, '');
        });
    }
});
</script>

<?php include __DIR__ . '/_footer.php'; ?>