<?php
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT title, image, thumb_image FROM slides WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if ($row) {
            if (!empty($row['image']) && file_exists(__DIR__ . '/../' . $row['image'])) {
                @unlink(__DIR__ . '/../' . $row['image']);
            }
            if (!empty($row['thumb_image']) && file_exists(__DIR__ . '/../' . $row['thumb_image'])) {
                @unlink(__DIR__ . '/../' . $row['thumb_image']);
            }
            $pdo->prepare("DELETE FROM slides WHERE id = :id")->execute([':id' => $id]);
            admin_flash('اسلاید حذف شد.', 'success');
        }
    } catch (Exception $e) {
        admin_flash('خطا در حذف: ' . $e->getMessage(), 'error');
    }
}

header('Location: /admin/slides.php');
exit;