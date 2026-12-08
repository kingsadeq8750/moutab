<?php
/**
 * api/account-address.php — مدیریت آدرس‌ها
 * مسیر: public_html/api/account-address.php
 */
require_once __DIR__ . '/../config/init.php';

auth_require();
$user = auth_user();
if (!$user) json_error('ابتدا وارد شوید', 401);

$userId = (int)$user['id'];

/* ═══════════ GET (برای ویرایش) ═══════════ */
if (($_GET['action'] ?? '') === 'get') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) json_error('شناسه نامعتبر', 422);

    try {
        $stmt = $pdo->prepare("SELECT * FROM user_addresses WHERE id = :id AND user_id = :uid");
        $stmt->execute([':id' => $id, ':uid' => $userId]);
        $addr = $stmt->fetch();
        if (!$addr) json_error('آدرس یافت نشد', 404);
        json_response(['status' => 'success', 'address' => $addr]);
    } catch (Exception $e) {
        json_error('خطای سرور', 500);
    }
}

/* ═══════════ POST ═══════════ */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('روش درخواست نامعتبر', 405);
}
if (function_exists('csrf_require')) csrf_require();

$action = $_POST['action'] ?? '';

/* ─────── DELETE ─────── */
if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) json_error('شناسه نامعتبر', 422);

    $pdo->prepare("DELETE FROM user_addresses WHERE id = :id AND user_id = :uid")
        ->execute([':id' => $id, ':uid' => $userId]);

    json_response(['status' => 'success', 'message' => 'آدرس حذف شد']);
}

/* ─────── SAVE (add / edit) ─────── */
$id         = (int)($_POST['id'] ?? 0);
$title      = trim($_POST['title']       ?? '');
$fullName   = trim($_POST['full_name']   ?? '');
$phone      = trim($_POST['phone']       ?? '');
$province   = trim($_POST['province']    ?? '');
$city       = trim($_POST['city']        ?? '');
$address    = trim($_POST['address']     ?? '');
$postalCode = trim($_POST['postal_code'] ?? '');
$isDefault  = !empty($_POST['is_default']);

if ($fullName === '')               json_error('نام گیرنده الزامی است', 422);
if (!preg_match('/^09\d{9}$/', $phone)) json_error('شماره موبایل معتبر نیست', 422);
if ($province === '')               json_error('استان الزامی است', 422);
if ($city === '')                   json_error('شهر الزامی است', 422);
if ($address === '')                json_error('آدرس الزامی است', 422);

try {
    $pdo->beginTransaction();

    /* اگر is_default → پاک کردن default قبلی */
    if ($isDefault) {
        $pdo->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = :uid")
            ->execute([':uid' => $userId]);
    }

    if ($id > 0) {
        /* Edit */
        $stmt = $pdo->prepare("
            UPDATE user_addresses SET
                title = :title, full_name = :fn, phone = :ph,
                province = :prov, city = :city, address = :addr,
                postal_code = :pc, is_default = :def
            WHERE id = :id AND user_id = :uid
        ");
        $stmt->execute([
            ':title' => $title ?: null,
            ':fn'    => $fullName,
            ':ph'    => $phone,
            ':prov'  => $province,
            ':city'  => $city,
            ':addr'  => $address,
            ':pc'    => $postalCode ?: null,
            ':def'   => $isDefault ? 1 : 0,
            ':id'    => $id,
            ':uid'   => $userId,
        ]);
        $message = 'آدرس ویرایش شد';
    } else {
        /* Add */
        $stmt = $pdo->prepare("
            INSERT INTO user_addresses
                (user_id, title, full_name, phone, province, city, address, postal_code, is_default)
            VALUES (:uid, :title, :fn, :ph, :prov, :city, :addr, :pc, :def)
        ");
        $stmt->execute([
            ':uid'   => $userId,
            ':title' => $title ?: null,
            ':fn'    => $fullName,
            ':ph'    => $phone,
            ':prov'  => $province,
            ':city'  => $city,
            ':addr'  => $address,
            ':pc'    => $postalCode ?: null,
            ':def'   => $isDefault ? 1 : 0,
        ]);
        $message = 'آدرس جدید ثبت شد';
    }

    $pdo->commit();

    json_response(['status' => 'success', 'message' => $message]);

} catch (Exception $e) {
    $pdo->rollBack();
    json_error('خطا در ذخیره: ' . $e->getMessage(), 500);
}