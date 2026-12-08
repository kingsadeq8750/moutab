<?php
/**
 * checkout.php — تسویه حساب
 * مسیر: public_html/checkout.php
 */
require_once __DIR__ . '/config/init.php';
require_once __DIR__ . '/helpers/coupon.php';

$sid = getCartSessionId();

/* ─────── آیتم‌های سبد ─────── */
$stmt = $pdo->prepare("
    SELECT c.id AS cart_id, c.quantity,
           p.id, p.title, p.slug, p.price, p.sale_price, p.image
    FROM cart c
    INNER JOIN products p ON p.id = c.product_id
    WHERE c.session_id = :sid AND p.status = 1
");
$stmt->execute([':sid' => $sid]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($items)) {
    header('Location: /cart.php');
    exit;
}

/* ─────── محاسبه ─────── */
$subtotal   = 0;
$totalItems = 0;
foreach ($items as $it) {
    $final = !empty($it['sale_price']) && (int)$it['sale_price'] < (int)$it['price']
           ? (int)$it['sale_price'] : (int)$it['price'];
    $subtotal   += $final * (int)$it['quantity'];
    $totalItems += (int)$it['quantity'];
}

/* ─────── کاربر ─────── */
$currentUser = function_exists('auth_user') ? auth_user() : null;
$isLoggedIn  = $currentUser !== null;

/* ─────── کد تخفیف ─────── */
$couponCode     = coupon_get_session();
$couponDiscount = 0;
$couponInfo     = null;

if ($couponCode !== '') {
    $result = coupon_find($pdo, $couponCode, $subtotal);

    if ($result['valid']) {
        $couponInfo = $result['coupon'];

        $uid   = $isLoggedIn ? (int)$currentUser['id'] : null;
        $phone = $currentUser['phone'] ?? null;

        if (coupon_can_user_use($pdo, $couponInfo, $uid, $phone)) {
            $couponDiscount = coupon_calculate($couponInfo, $subtotal);
        } else {
            $couponInfo = null;
            coupon_clear_session();
            $couponCode = '';
        }
    } else {
        coupon_clear_session();
        $couponCode = '';
    }
}

$grandTotal = max(0, $subtotal - $couponDiscount);

/* ─────── تنظیمات درگاه ─────── */
$paymentConfig = file_exists(__DIR__ . '/config/payment.php')
    ? require __DIR__ . '/config/payment.php'
    : [];
$paymentMethods = $paymentConfig['payment_methods'] ?? 'both';
$paymentMaintenance = !empty($paymentConfig['maintenance']);

$showOnline = in_array($paymentMethods, ['online', 'both'], true) && !$paymentMaintenance;
$showCod    = in_array($paymentMethods, ['cod', 'both'], true);

/* ─────── پیش‌فرض‌های فرم ─────── */
$form = [
    'name'    => $currentUser['name']  ?? '',
    'phone'   => $currentUser['phone'] ?? '',
    'email'   => $currentUser['email'] ?? '',
    'address' => '',
    'note'    => '',
];

$errors = [];
$success = false;
$orderCode = '';

/* ─────── پیام خطای پرداخت از session ─────── */
if (!empty($_SESSION['payment_error'])) {
    $errors[] = $_SESSION['payment_error'];
    unset($_SESSION['payment_error']);
}

/* ─────── پردازش ─────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name']    = trim($_POST['name']    ?? '');
    $form['phone']   = trim($_POST['phone']   ?? '');
    $form['email']   = trim($_POST['email']   ?? '');
    $form['address'] = trim($_POST['address'] ?? '');
    $form['note']    = trim($_POST['note']    ?? '');

    /* Validation */
    if ($form['name'] === '') {
        $errors[] = 'نام و نام خانوادگی الزامی است.';
    }
    if (!preg_match('/^09\d{9}$/', $form['phone'])) {
        $errors[] = 'شماره موبایل معتبر نیست (مثال: 09123456789).';
    }
    if ($form['email'] !== '' && !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'ایمیل معتبر نیست.';
    }
    if ($form['address'] === '') {
        $errors[] = 'آدرس الزامی است.';
    }

    /* ثبت سفارش */
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            /* ─── بررسی ستون‌های جدول orders ─── */
            $columns = $pdo->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN, 0);

            /* ─── کد سفارش ─── */
            $orderCode = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            /* ─── ساخت $fields کامل ─── */
            $fields = [
                'order_code'       => $orderCode,
                'customer_name'    => $form['name'],
                'customer_phone'   => $form['phone'],
                'customer_email'   => $form['email'] ?: null,
                'customer_address' => $form['address'],
                'total_amount'     => $grandTotal,
                'status'           => 'pending',
            ];

            if ($isLoggedIn && in_array('user_id', $columns, true)) {
                $fields['user_id'] = (int)$currentUser['id'];
            }

            if (in_array('note', $columns, true)) {
                $fields['note'] = $form['note'] ?: null;
            }

            /* کد تخفیف */
            if ($couponInfo && $couponDiscount > 0) {
                if (in_array('coupon_code', $columns, true)) {
                    $fields['coupon_code'] = $couponInfo['code'];
                }
                if (in_array('coupon_discount', $columns, true)) {
                    $fields['coupon_discount'] = $couponDiscount;
                }
            }

            /* ─── فیلتر ستون‌ها ─── */
            $fields = array_filter($fields, function ($k) use ($columns) {
                return in_array($k, $columns, true);
            }, ARRAY_FILTER_USE_KEY);

            /* ─── ساخت SQL ─── */
            $cols = array_keys($fields);
            $placeholders = array_map(function ($c) { return ':' . $c; }, $cols);

            $sql = "INSERT INTO orders (" . implode(',', $cols) . ") VALUES (" . implode(',', $placeholders) . ")";

            $params = [];
            foreach ($fields as $k => $v) {
                $params[':' . $k] = $v;
            }

            $pdo->prepare($sql)->execute($params);
            $orderId = (int)$pdo->lastInsertId();

            /* ─── order_items ─── */
            $itemSql = "INSERT INTO order_items (order_id, product_id, product_title, price, quantity)
                        VALUES (:oid, :pid, :title, :price, :qty)";
            $itemStmt = $pdo->prepare($itemSql);

            foreach ($items as $it) {
                $price = !empty($it['sale_price']) && (int)$it['sale_price'] < (int)$it['price']
                       ? (int)$it['sale_price'] : (int)$it['price'];
                $itemStmt->execute([
                    ':oid'   => $orderId,
                    ':pid'   => (int)$it['id'],
                    ':title' => $it['title'],
                    ':price' => $price,
                    ':qty'   => (int)$it['quantity'],
                ]);
            }

            /* ─── ثبت استفاده از کد تخفیف ─── */
            if ($couponInfo && $couponDiscount > 0) {
                $uid = $isLoggedIn ? (int)$currentUser['id'] : null;
                coupon_mark_used($pdo, (int)$couponInfo['id'], $uid, $form['phone'], $orderId);
            }

            /* ─── پاک کردن سبد ─── */
            $pdo->prepare("DELETE FROM cart WHERE session_id = :sid")->execute([':sid' => $sid]);

            /* ─── پاک کردن کد تخفیف ─── */
            coupon_clear_session();

            $pdo->commit();

            $_SESSION['last_order_code'] = $orderCode;

            /* ═══════ بررسی روش پرداخت ═══════ */
            $method = $_POST['payment_method'] ?? 'online';

            if ($method === 'cod') {
                /* پرداخت در محل — مستقیم موفق */
                $success = true;
            } else {
                /* آنلاین — ریدایرکت به درگاه */
                header('Location: /payment/start.php?order=' . $orderId);
                exit;
            }

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'خطا در ثبت سفارش: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'تسویه حساب | آرایشی';
?>
<!doctype html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#b32a65">
<meta name="color-scheme" content="light dark">
<title><?= e($pageTitle) ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">

<?php
$cssFiles = ['base', 'header', 'cart', 'footer', 'responsive'];
foreach ($cssFiles as $file) {
    $p = __DIR__ . '/assets/css/' . $file . '.css';
    if (file_exists($p)) {
        echo '<link rel="stylesheet" href="/assets/css/' . $file . '.css?v=' . filemtime($p) . '">' . PHP_EOL;
    }
}
?>
</head>
<body>

<a href="#main" class="skip-link">رفتن به محتوای اصلی</a>

<?php include __DIR__ . '/components/header.php'; ?>

<main id="main">
<div class="cart-page">
    <div class="cart-inner">

<?php if ($success): ?>

    <!-- ═══════════ SUCCESS (پرداخت در محل) ═══════════ -->
    <div class="checkout-success">
        <div class="success-icon">✓</div>
        <h1>سفارش شما ثبت شد</h1>
        <p>کد پیگیری سفارش:</p>
        <div class="success-code"><?= e($orderCode) ?></div>
        <p class="success-note">
            پرداخت هنگام تحویل کالا انجام می‌شود.
            همکاران ما به‌زودی با شما تماس خواهند گرفت.
        </p>
        <div class="success-actions">
            <a href="/auth/account.php?tab=orders" class="success-btn">پیگیری سفارش</a>
            <a href="/products.php" class="success-btn success-btn-alt">ادامه خرید</a>
        </div>
    </div>

<?php else: ?>

    <!-- ═══════════ HEADER ═══════════ -->
    <div class="cart-header">
        <h1 class="cart-title">تسویه حساب</h1>
        <div class="cart-count"><?= $totalItems ?> کالا</div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="checkout-errors">
            <?php foreach ($errors as $er): ?>
                <div>• <?= e($er) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="cart-layout">

        <!-- ───── فرم ───── -->
        <div class="cart-items">
            <form method="post" class="checkout-form" id="checkoutForm" novalidate>

                <!-- ═══════ بخش ۱: اطلاعات گیرنده ═══════ -->
                <div class="checkout-section">
                    <h2 class="checkout-section-title">اطلاعات گیرنده</h2>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="ckName">نام و نام خانوادگی <span class="req">*</span></label>
                            <input type="text" id="ckName" name="name" required
                                   value="<?= e($form['name']) ?>"
                                   placeholder="مثلاً: سارا احمدی">
                        </div>
                    </div>

                    <div class="form-row form-row-2">
                        <div class="form-field">
                            <label for="ckPhone">شماره موبایل <span class="req">*</span></label>
                            <input type="tel" id="ckPhone" name="phone" required
                                   value="<?= e($form['phone']) ?>"
                                   placeholder="09123456789"
                                   inputmode="numeric" maxlength="11" dir="ltr">
                        </div>
                        <div class="form-field">
                            <label for="ckEmail">ایمیل <span class="opt">(اختیاری)</span></label>
                            <input type="email" id="ckEmail" name="email"
                                   value="<?= e($form['email']) ?>"
                                   placeholder="example@gmail.com" dir="ltr">
                        </div>
                    </div>
                </div>

                <!-- ═══════ بخش ۲: آدرس تحویل ═══════ -->
                <div class="checkout-section">
                    <h2 class="checkout-section-title">آدرس تحویل</h2>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="ckAddress">آدرس کامل <span class="req">*</span></label>
                            <textarea id="ckAddress" name="address" required rows="4"
                                      placeholder="استان، شهر، خیابان، کوچه، پلاک، واحد"><?= e($form['address']) ?></textarea>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-field">
                            <label for="ckNote">توضیحات سفارش <span class="opt">(اختیاری)</span></label>
                            <textarea id="ckNote" name="note" rows="2"
                                      placeholder="مثلاً: قبل از ارسال تماس بگیرید"><?= e($form['note']) ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- ═══════ بخش ۳: روش پرداخت ═══════ -->
                <?php if ($showOnline || $showCod): ?>
                <div class="checkout-section">
                    <h2 class="checkout-section-title">روش پرداخت</h2>

                    <div class="payment-methods">

                        <?php if ($showOnline): ?>
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="online"
                                       <?= $showOnline ? 'checked' : '' ?>>
                                <div class="pm-content">
                                    <div class="pm-icon">💳</div>
                                    <div class="pm-info">
                                        <div class="pm-title">پرداخت آنلاین</div>
                                        <div class="pm-desc">درگاه امن زرین‌پال — همه کارت‌های شتاب</div>
                                    </div>
                                </div>
                            </label>
                        <?php endif; ?>

                        <?php if ($showCod): ?>
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="cod"
                                       <?= !$showOnline ? 'checked' : '' ?>>
                                <div class="pm-content">
                                    <div class="pm-icon">🚚</div>
                                    <div class="pm-info">
                                        <div class="pm-title">پرداخت در محل</div>
                                        <div class="pm-desc">پرداخت هنگام تحویل کالا</div>
                                    </div>
                                </div>
                            </label>
                        <?php endif; ?>

                    </div>

                    <?php if (!$showOnline && $paymentMaintenance): ?>
                        <div class="checkout-payment-error" style="margin-top:14px;margin-bottom:0">
                            ⚠️ درگاه پرداخت آنلاین موقتاً غیرفعال است. لطفاً از پرداخت در محل استفاده کنید.
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if (!$isLoggedIn): ?>
                    <div class="checkout-login-hint">
                        حساب کاربری دارید؟
                        <a href="/auth/login.php?redirect=/checkout.php">وارد شوید</a>
                        تا سریع‌تر تسویه کنید.
                    </div>
                <?php endif; ?>

                <button type="submit" class="checkout-submit" id="checkoutBtn">
                    <span>ثبت نهایی سفارش</span>
                    <svg viewBox="0 0 24 24" width="18" height="18">
                        <path d="m15 18-6-6 6-6" fill="none" stroke="currentColor"
                              stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>

            </form>
        </div>

        <!-- ───── خلاصه سفارش ───── -->
        <aside class="cart-summary">
            <div class="summary-card">
                <h2 class="summary-title">سفارش شما</h2>

                <div class="checkout-items">
                    <?php foreach ($items as $it):
                        $img = !empty($it['image']) && file_exists(__DIR__ . '/' . $it['image'])
                             ? '/' . ltrim($it['image'], '/') : '';
                        $final = !empty($it['sale_price']) && (int)$it['sale_price'] < (int)$it['price']
                               ? (int)$it['sale_price'] : (int)$it['price'];
                        $qty = (int)$it['quantity'];
                    ?>
                        <div class="checkout-item">
                            <div class="checkout-item-img">
                                <?php if ($img): ?>
                                    <img src="<?= e($img) ?>" alt="">
                                <?php else: ?>
                                    <span>🛍️</span>
                                <?php endif; ?>
                            </div>
                            <div class="checkout-item-info">
                                <div class="checkout-item-title">
                                    <?= e($it['title']) ?>
                                </div>
                                <div class="checkout-item-meta">
                                    <?= $qty ?> × <?= number_format($final) ?> تومان
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-divider"></div>

                <div class="summary-row">
                    <span>تعداد کالا</span>
                    <strong><?= $totalItems ?></strong>
                </div>

                <div class="summary-row">
                    <span>جمع کل</span>
                    <strong><?= number_format($subtotal) ?> <span>تومان</span></strong>
                </div>

                <?php if ($couponDiscount > 0 && $couponInfo): ?>
                    <div class="summary-row summary-discount">
                        <span>تخفیف (<?= e($couponInfo['code']) ?>)</span>
                        <strong>−<?= number_format($couponDiscount) ?> <span>تومان</span></strong>
                    </div>
                <?php endif; ?>

                <div class="summary-row">
                    <span>هزینه ارسال</span>
                    <strong>محاسبه در مرحله بعد</strong>
                </div>

                <div class="summary-divider"></div>

                <div class="summary-total">
                    <span>مبلغ قابل پرداخت</span>
                    <div class="summary-total-value">
                        <strong class="ss02"><?= number_format($grandTotal) ?></strong>
                        <span>تومان</span>
                    </div>
                </div>

                <div class="summary-features">
                    <div class="sf-item">
                        <span>✓</span>
                        <span>ضمانت اصالت کالا</span>
                    </div>
                    <div class="sf-item">
                        <span>🚚</span>
                        <span>ارسال سریع</span>
                    </div>
                    <div class="sf-item">
                        <span>🔒</span>
                        <span>پرداخت امن</span>
                    </div>
                </div>

                <?php if ($couponDiscount > 0): ?>
                    <div style="margin-top:14px;padding-top:14px;border-top:1px dashed var(--c-border, #eee7ec);font-size:.75rem;color:#1a7a3f;text-align:center;font-weight:700">
                        ✓ کد تخفیف روی این سفارش اعمال شد
                    </div>
                <?php endif; ?>
            </div>
        </aside>

    </div>

<?php endif; ?>

    </div>
</div>
</main>

<?php include __DIR__ . '/components/footer.php'; ?>

<script>
/* ═══════ بررسی فرم قبل از submit ═══════ */
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('checkoutForm');
    var btn  = document.getElementById('checkoutBtn');
    if (!form || !btn) return;

    form.addEventListener('submit', function (e) {
        /* چک فیلدهای الزامی */
        var name    = document.getElementById('ckName');
        var phone   = document.getElementById('ckPhone');
        var address = document.getElementById('ckAddress');

        var ok = true;
        [name, phone, address].forEach(function (el) {
            if (!el) return;
            if (el.value.trim() === '') {
                el.style.borderColor = '#d7194b';
                ok = false;
            } else {
                el.style.borderColor = '';
            }
        });

        /* چک شماره موبایل */
        if (phone && phone.value.trim() !== '') {
            var v = phone.value.replace(/\D/g, '');
            if (!/^09\d{9}$/.test(v)) {
                phone.style.borderColor = '#d7194b';
                ok = false;
            }
        }

        /* چک radio پرداخت */
        var method = document.querySelector('input[name="payment_method"]:checked');
        if (!method) {
            alert('لطفاً روش پرداخت را انتخاب کنید.');
            ok = false;
        }

        if (!ok) {
            e.preventDefault();
            var firstErr = form.querySelector('input[style*="d7194b"], textarea[style*="d7194b"]');
            if (firstErr) firstErr.focus();
            return false;
        }

        /* نمایش loading */
        btn.disabled = true;
        var span = btn.querySelector('span');
        if (span) span.textContent = 'در حال پردازش...';
    });

    /* تبدیل اعداد فارسی به انگلیسی در فیلد موبایل */
    var phoneInput = document.getElementById('ckPhone');
    if (phoneInput) {
        phoneInput.addEventListener('input', function (e) {
            e.target.value = e.target.value
                .replace(/[۰-۹]/g, function (c) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(c); })
                .replace(/[٠-٩]/g, function (c) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(c); })
                .replace(/\D/g, '')
                .slice(0, 11);
            e.target.style.borderColor = '';
        });
    }

    /* پاک کردن خطای border در ورودی‌ها */
    ['ckName', 'ckAddress'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', function () {
                el.style.borderColor = '';
            });
        }
    });
});
</script>

<?php
$jsFiles = ['theme', 'menu', 'cart'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/assets/js/' . $file . '.js';
    if (file_exists($p)) {
        echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
    }
}
?>
</body>
</html>