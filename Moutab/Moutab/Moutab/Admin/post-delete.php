<?php
require_once __DIR__ . '/_bootstrap.php';
admin_require();

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT title, cover FROM posts WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if ($row) {
            if (!empty($row['cover']) && file_exists(__DIR__ . '/../' . $row['cover'])) {
                @unlink(__DIR__ . '/../' . $row['cover']);
            }
            $pdo->prepare("DELETE FROM posts WHERE id = :id")->execute([':id' => $id]);
            admin_flash('پست حذف شد.', 'success');
        }
    } catch (Exception $e) {
        admin_flash('خطا: ' . $e->getMessage(), 'error');
    }
}

header('Location: /admin/posts.php');
exit;