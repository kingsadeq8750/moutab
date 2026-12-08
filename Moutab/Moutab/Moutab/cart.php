<?php
/**
 * cart.php — سبد خرید
 * مسیر: public_html/cart.php
 */
require_once __DIR__ . '/config/init.php';

$sid = getCartSessionId();

/* ─────── آیتم‌های سبد ─────── */
$stmt = $pdo->prepare("
    SELECT c.id AS cart_id, c.quantity,
           p.id, p.title, p.slug, p.price, p.sale_price, p.image, p.stock
    FROM cart c
    INNER JOIN products p ON p.id = c.product_id
    WHERE c.session_id = :sid AND p.status = 1
    ORDER BY c.created_at DESC
");
$stmt->execute([':sid' => $sid]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ─────── محاسبه ─────── */
$subtotal   = 0;
$totalItems = 0;
$totalSave  = 0;

foreach ($items as $it) {
    $hasSale = !empty($it['sale_price']) && (int)$it['sale_price'] < (int)$it['price'];
    $final   = $hasSale ? (int)$it['sale_price'] : (int)$it['price'];
    $old     = $hasSale ? (int)$it['price'] : 0;
    $qty     = (int)$it['quantity'];

    $subtotal   += $final * $qty;
    $totalItems += $qty;
    if ($old > 0) $totalSave += ($old - $final) * $qty;
}
/* ─────── کد تخفیف ─────── */
require_once __DIR__ . '/helpers/coupon.php';

$couponCode     = coupon_get_session();
$couponDiscount = 0;
$couponInfo     = null;

if ($couponCode !== '') {
    $result = coupon_find($pdo, $couponCode, $subtotal);

    if ($result['valid']) {
        $couponInfo = $result['coupon'];
        $couponDiscount = coupon_calculate($couponInfo, $subtotal);
    } else {
        /* کد نامعتبر شده — پاکش کن */
        coupon_clear_session();
        $couponCode = '';
    }
}

$grandTotal = max(0, $subtotal - $couponDiscount);
$pageTitle = 'سبد خرید | آرایشی';
?>
<!doctype html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#b32a65">
<meta name="color-scheme" content="light dark">
<meta name="csrf-token" content="<?= function_exists('csrf_token') ? csrf_token() : '' ?>">
<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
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

        <!-- ═══════════ HEADER ═══════════ -->
        <div class="cart-header">
            <h1 class="cart-title">سبد خرید</h1>
            <?php if (!empty($items)): ?>
                <div class="cart-count"><?= $totalItems ?> کالا</div>
            <?php endif; ?>
        </div>

        <?php if (empty($items)): ?>

            <!-- ═══════════ EMPTY ═══════════ -->
            <div class="cart-empty">
                <div class="cart-empty-icon">🛒</div>
                <h2>سبد خرید شما خالی است</h2>
                <p>محصولی انتخاب نکرده‌اید. برای خرید، به فروشگاه بروید.</p>
                <a href="/products.php" class="cart-empty-btn">مشاهده محصولات</a>
            </div>

        <?php else: ?>

            <!-- ═══════════ LAYOUT ═══════════ -->
            <div class="cart-layout">

                <!-- ───── لیست آیتم‌ها ───── -->
                <div class="cart-items">

                    <?php foreach ($items as $it):
                        $img = !empty($it['image']) && file_exists(__DIR__ . '/' . $it['image'])
                             ? '/' . ltrim($it['image'], '/') : '';
                        $hasSale = !empty($it['sale_price']) && (int)$it['sale_price'] < (int)$it['price'];
                        $final = $hasSale ? (int)$it['sale_price'] : (int)$it['price'];
                        $old = $hasSale ? (int)$it['price'] : 0;
                        $qty = (int)$it['quantity'];
                        $stock = (int)$it['stock'];
                        $lineTotal = $final * $qty;
                        $link = '/product.php?slug=' . urlencode($it['slug']);
                    ?>
                        <div class="cart-item" data-cart-id="<?= (int)$it['cart_id'] ?>">

                            <a href="<?= htmlspecialchars($link, ENT_QUOTES, 'UTF-8') ?>" class="cart-item-image">
                                <?php if ($img): ?>
                                    <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($it['title'], ENT_QUOTES, 'UTF-8') ?>">
                                <?php else: ?>
                                    <span>🛍️</span>
                                <?php endif; ?>
                            </a>

                            <div class="cart-item-info">
                                <a href="<?= htmlspecialchars($link, ENT_QUOTES, 'UTF-8') ?>" class="cart-item-title-link">
                                    <h3 class="cart-item-title"><?= htmlspecialchars($it['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                </a>

                                <div class="cart-item-price">
                                    <?php if ($old > 0): ?>
                                        <del><?= number_format($old) ?></del>
                                    <?php endif; ?>
                                    <strong><?= number_format($final) ?> <span>تومان</span></strong>
                                </div>

                                <?php if ($stock <= 0): ?>
                                    <span class="cart-item-out">ناموجود</span>
                                <?php elseif ($stock < 5): ?>
                                    <span class="cart-item-low">فقط <?= $stock ?> عدد باقی مانده</span>
                                <?php endif; ?>
                            </div>

                            <!-- تعداد -->
                            <div class="cart-item-qty">
                                <button type="button" class="cart-qty-btn cart-qty-minus" data-action="decrement">−</button>
                                <input type="number" class="cart-qty-input"
                                       value="<?= $qty ?>"
                                       min="1" max="<?= max(1, $stock) ?>"
                                       data-cart-id="<?= (int)$it['cart_id'] ?>">
                                <button type="button" class="cart-qty-btn cart-qty-plus" data-action="increment">+</button>
                            </div>

                            <!-- جمع ردیف -->
                            <div class="cart-item-total">
                                <div class="cart-line-total"><?= number_format($lineTotal) ?> <span>تومان</span></div>
                            </div>

                            <!-- حذف -->
                            <button type="button" class="cart-remove" data-cart-id="<?= (int)$it['cart_id'] ?>" aria-label="حذف">
                                <svg viewBox="0 0 24 24" width="16" height="16">
                                    <path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor"
                                          stroke-width="2.2" stroke-linecap="round"/>
                                </svg>
                            </button>
                        </div>
                    <?php endforeach; ?>

                    <div class="cart-actions">
                        <a href="/products.php" class="cart-continue">
                            <svg viewBox="0 0 24 24" width="16" height="16">
                                <path d="m15 18-6-6 6-6" fill="none" stroke="currentColor"
                                      stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>ادامه خرید</span>
                        </a>

                        <button type="button" class="cart-clear" id="clearCart">
                            خالی کردن سبد
                        </button>
                    </div>
                </div>

                <!-- ───── سایدبار خلاصه ───── -->
                <aside class="cart-summary">
                    <div class="summary-card">
                        <h2 class="summary-title">خلاصه سفارش</h2>

                        <div class="summary-row">
                            <span>تعداد کالا</span>
                            <strong><?= $totalItems ?></strong>
                        </div>

                        <div class="summary-row">
                            <span>جمع کل</span>
                            <strong><?= number_format($subtotal) ?> <span>تومان</span></strong>
                        </div>

                        <?php if ($totalSave > 0): ?>
                            <div class="summary-row summary-save">
                                <span>سود شما</span>
                                <strong>−<?= number_format($totalSave) ?> <span>تومان</span></strong>
                            </div>
                        <?php endif; ?>


                      <!-- کد تخفیف -->
<div class="coupon-box">
    <label class="coupon-label">کد تخفیف دارید؟</label>

    <?php if ($couponInfo): ?>
        <div class="coupon-applied">
            <div class="coupon-applied-info">
                <span class="coupon-applied-code"><?= e($couponInfo['code']) ?></span>
                <span class="coupon-applied-value">
                    −<?= number_format($couponDiscount) ?> تومان
                </span>
            </div>
            <button type="button" class="coupon-remove" id="couponRemove"
                    aria-label="حذف کد">×</button>
        </div>
    <?php else: ?>
        <div class="coupon-input-wrap">
            <input type="text" id="couponInput" placeholder="کد را وارد کنید"
                   dir="ltr" autocomplete="off"
                   value="">
            <button type="button" id="couponApply">اعمال</button>
        </div>
    <?php endif; ?>
</div>

<?php if ($couponDiscount > 0): ?>
    <div class="summary-row summary-discount">
        <span>تخفیف کد تخفیف</span>
        <strong>−<?= number_format($couponDiscount) ?> <span>تومان</span></strong>
    </div>
<?php endif; ?>

                        <?php if ($couponDiscount > 0): ?>
                            <div class="summary-row summary-discount">
                                <span>تخفیف کد</span>
                                <strong>−<?= number_format($couponDiscount) ?> <span>تومان</span></strong>
                            </div>
                        <?php endif; ?>

                        <div class="summary-divider"></div>

                        <div class="summary-total">
                            <span>مبلغ قابل پرداخت</span>
                            <div class="summary-total-value">
                                <strong class="ss02"><?= number_format($grandTotal) ?></strong>
                                <span>تومان</span>
                            </div>
                        </div>

                        <a href="/checkout.php" class="checkout-btn">
                            <span>ادامه و تسویه حساب</span>
                            <svg viewBox="0 0 24 24" width="18" height="18">
                                <path d="m15 18-6-6 6-6" fill="none" stroke="currentColor"
                                      stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </a>

                        <div class="summary-features">
                            <div class="sf-item">
                                <span>✓</span>
                                <span>ضمانت اصالت کالا</span>
                            </div>
                            <div class="sf-item">
                                <span>🚚</span>
                                <span>ارسال سریع</span>
                            </div>
                        </div>
                    </div>
                </aside>

            </div>

        <?php endif; ?>
    </div>
</div>
</main>

<?php include __DIR__ . '/components/footer.php'; ?>

<script>
window.CART_PAGE = {
    csrf: '<?= function_exists('csrf_token') ? csrf_token() : '' ?>',
    subtotal: <?= (int)$subtotal ?>
};
</script>

<?php
$jsFiles = ['menu', 'cart'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/assets/js/' . $file . '.js';
    if (file_exists($p)) {
        echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
    }
}
?>
</body>
</html>