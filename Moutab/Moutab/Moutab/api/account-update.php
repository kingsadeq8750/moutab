<?php
/**
 * api/account-update.php — ذخیره اطلاعات کاربر
 * مسیر: public_html/api/account-update.php
 */
require_once __DIR__ . '/../config/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('روش درخواست نامعتبر', 405);
}
if (function_exists('csrf_require')) csrf_require();

auth_require();
$user = auth_user();
if (!$user) json_error('ابتدا وارد شوید', 401);

$name  = trim($_POST['name']  ?? '');
$email = trim($_POST['email'] ?? '');

if ($name !== '' && mb_strlen($name) < 2) {
    json_error('نام باید حداقل ۲ کاراکتر باشد', 422, ['field' => 'name']);
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error('ایمیل معتبر نیست', 422, ['field' => 'email']);
}

try {
    $stmt = $pdo->prepare("
        UPDATE users SET name = :name, email = :email WHERE id = :id
    ");
    $stmt->execute([
        ':name'  => $name ?: null,
        ':email' => $email ?: null,
        ':id'    => (int)$user['id'],
    ]);
} catch (Exception $e) {
    json_error('خطا در ذخیره: ' . $e->getMessage(), 500);
}

json_response([
    'status'  => 'success',
    'message' => 'اطلاعات با موفقیت ذخیره شد',
]);