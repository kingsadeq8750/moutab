<?php
/**
 * cart-action.php — عملیات سبد خرید
 * action=add | update | remove | clear | coupon
 */
require_once __DIR__ . '/helpers/coupon.php';
require_once __DIR__ . '/config/init.php';

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
       && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function respond($data, $isAjax, $redirect = null) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($redirect) {
        header('Location: ' . $redirect);
        exit;
    }
    header('Location: /cart.php');
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$sid    = getCartSessionId();

/* ═══════════════ ADD ═══════════════ */
if ($action === 'add') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $quantity  = max(1, (int) ($_POST['quantity'] ?? 1));

    if ($productId <= 0) {
        respond(['status' => 'error', 'message' => 'محصول نامعتبر است'], $isAjax);
    }

    $stmt = $pdo->prepare("SELECT id, stock FROM products WHERE id = :id AND status = 1");
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();

    if (!$product || (int)$product['stock'] <= 0) {
        respond(['status' => 'error', 'message' => 'محصول موجود نیست'], $isAjax);
    }

    $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE session_id = :sid AND product_id = :pid");
    $stmt->execute([':sid' => $sid, ':pid' => $productId]);
    $existing = $stmt->fetch();

    if ($existing) {
        $newQty = min((int)$existing['quantity'] + $quantity, (int)$product['stock']);
        $pdo->prepare("UPDATE cart SET quantity = :q WHERE id = :id")
            ->execute([':q' => $newQty, ':id' => $existing['id']]);
    } else {
        $qty = min($quantity, (int)$product['stock']);
        $pdo->prepare("INSERT INTO cart (session_id, product_id, quantity) VALUES (:sid, :pid, :q)")
            ->execute([':sid' => $sid, ':pid' => $productId, ':q' => $qty]);
    }

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE session_id = :sid");
    $stmt->execute([':sid' => $sid]);
    $count = (int)$stmt->fetchColumn();

    respond(['status' => 'success', 'count' => $count, 'message' => 'به سبد اضافه شد'],
            $isAjax, $_SERVER['HTTP_REFERER'] ?? '/products.php');
}

/* ═══════════════ UPDATE ═══════════════ */
if ($action === 'update') {
    $cartId = (int) ($_POST['cart_id'] ?? 0);
    $qty    = max(0, (int) ($_POST['quantity'] ?? 1));

    if ($cartId <= 0) {
        respond(['status' => 'error', 'message' => 'سبد نامعتبر است'], $isAjax);
    }

    if ($qty === 0) {
        $pdo->prepare("DELETE FROM cart WHERE id = :id AND session_id = :sid")
            ->execute([':id' => $cartId, ':sid' => $sid]);
    } else {
        $pdo->prepare("UPDATE cart SET quantity = :q WHERE id = :id AND session_id = :sid")
            ->execute([':q' => $qty, ':id' => $cartId, ':sid' => $sid]);
    }

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE session_id = :sid");
    $stmt->execute([':sid' => $sid]);
    $count = (int)$stmt->fetchColumn();

    respond(['status' => 'success', 'count' => $count], $isAjax, '/cart.php');
}

/* ═══════════════ REMOVE ═══════════════ */
if ($action === 'remove') {
    $cartId = (int) ($_POST['cart_id'] ?? $_GET['id'] ?? 0);

    if ($cartId > 0) {
        $pdo->prepare("DELETE FROM cart WHERE id = :id AND session_id = :sid")
            ->execute([':id' => $cartId, ':sid' => $sid]);
    }

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE session_id = :sid");
    $stmt->execute([':sid' => $sid]);
    $count = (int)$stmt->fetchColumn();

    respond(['status' => 'success', 'count' => $count], $isAjax, '/cart.php');
}

/* ═══════════════ CLEAR ═══════════════ */
if ($action === 'clear') {
    $pdo->prepare("DELETE FROM cart WHERE session_id = :sid")->execute([':sid' => $sid]);

    respond(['status' => 'success', 'count' => 0], $isAjax, '/cart.php');
}

/* ═══════════════ COUPON ═══════════════ */
if ($action === 'coupon') {

    /* ─── حذف کد (اگر خواست) ─── */
    if (isset($_POST['remove']) && $_POST['remove'] === '1') {
        coupon_clear_session();
        respond(['status' => 'success', 'message' => 'کد تخفیف حذف شد'], $isAjax, '/cart.php');
    }

    $code = trim($_POST['code'] ?? '');

    if ($code === '') {
        respond(['status' => 'error', 'message' => 'کد تخفیف را وارد کنید'], $isAjax);
    }

    /* ─── محاسبه subtotal فعلی سبد ─── */
    $stmt = $pdo->prepare("
        SELECT c.quantity, p.price, p.sale_price
        FROM cart c
        INNER JOIN products p ON p.id = c.product_id
        WHERE c.session_id = :sid AND p.status = 1
    ");
    $stmt->execute([':sid' => $sid]);
    $subtotal = 0;
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $it) {
        $final = !empty($it['sale_price']) && (int)$it['sale_price'] < (int)$it['price']
               ? (int)$it['sale_price'] : (int)$it['price'];
        $subtotal += $final * (int)$it['quantity'];
    }

    /* ─── اعتبارسنجی از DB ─── */
    $result = coupon_find($pdo, $code, $subtotal);

    if (!$result['valid']) {
        respond(['status' => 'error', 'message' => $result['reason'] ?? 'کد نامعتبر'], $isAjax);
    }

    $coupon = $result['coupon'];

    /* ─── چک محدودیت کاربر ─── */
    $currentUserId = function_exists('auth_id') ? auth_id() : null;
    $currentPhone  = null;

    if (function_exists('auth_user')) {
        $u = auth_user();
        if ($u) $currentPhone = $u['phone'] ?? null;
    }

    if (!coupon_can_user_use($pdo, $coupon, $currentUserId, $currentPhone)) {
        respond(['status' => 'error', 'message' => 'شما قبلاً از این کد تخفیف استفاده کرده‌اید'], $isAjax);
    }

    /* ─── محاسبه تخفیف برای نمایش ─── */
    $discount = coupon_calculate($coupon, $subtotal);

    coupon_apply_session($coupon['code']);

    respond([
        'status'   => 'success',
        'message'  => 'کد تخفیف اعمال شد',
        'discount' => $discount,
        'code'     => $coupon['code'],
    ], $isAjax, '/cart.php');
}

/* ═══════════════ DEFAULT ═══════════════ */
header('Location: /cart.php');
exit;