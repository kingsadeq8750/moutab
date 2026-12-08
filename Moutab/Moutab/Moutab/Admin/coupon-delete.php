<?php
/**
 * admin/coupon-delete.php
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    try {
        $pdo->prepare("DELETE FROM coupons WHERE id = :id")->execute([':id' => $id]);
        admin_flash('کد تخفیف حذف شد.', 'success');
    } catch (Exception $e) {
        admin_flash('خطا: ' . $e->getMessage(), 'error');
    }
}

header('Location: /admin/coupons.php');
exit;