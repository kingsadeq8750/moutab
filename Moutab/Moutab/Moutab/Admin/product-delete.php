<?php
/**
 * admin/product-delete.php — حذف محصول
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    try {
        /* دریافت عکس برای حذف فیزیکی */
        $stmt = $pdo->prepare("SELECT title, image FROM products WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if ($row) {
            /* حذف عکس */
            if (!empty($row['image']) && file_exists(__DIR__ . '/../' . $row['image'])) {
                @unlink(__DIR__ . '/../' . $row['image']);
            }

            /* حذف از دیتابیس */
            $pdo->prepare("DELETE FROM products WHERE id = :id")->execute([':id' => $id]);

            /* پاک کردن از سبدها */
            try {
                $pdo->prepare("DELETE FROM cart WHERE product_id = :id")->execute([':id' => $id]);
            } catch (Exception $e) {}

            admin_flash('محصول «' . ($row['title'] ?? '') . '» حذف شد.', 'success');
        } else {
            admin_flash('محصول یافت نشد.', 'error');
        }
    } catch (Exception $e) {
        admin_flash('خطا در حذف: ' . $e->getMessage(), 'error');
    }
}

header('Location: /admin/products.php');
exit;