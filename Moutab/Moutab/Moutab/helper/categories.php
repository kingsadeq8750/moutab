<?php
/**
 * helpers/categories.php
 * توابع دریافت دسته‌بندی برای منو
 */

if (!function_exists('get_header_categories')) {

    /**
     * دسته‌های فعال برای منوی هدر — با کش استاتیک
     */
    function get_header_categories(PDO $pdo): array {
        static $cache = null;
        if ($cache !== null) return $cache;

        try {
            $stmt = $pdo->query("
                SELECT id, title, slug, parent_id, icon
                FROM categories
                WHERE status = 1
                ORDER BY sort_order ASC, id ASC
            ");
            $cache = $stmt->fetchAll() ?: [];
        } catch (Exception $e) {
            // اگر جدول یا ستون نبود، fallback خالی
            $cache = [];
        }

        return $cache;
    }

    /**
     * درخت دسته‌ها — والدین با فرزندان
     */
    function get_categories_tree(PDO $pdo, ?int $parentId = null): array {
        $all = get_header_categories($pdo);
        $tree = [];

        foreach ($all as $cat) {
            if ((int)($cat['parent_id'] ?? 0) === (int)($parentId ?? 0)) {
                $cat['children'] = get_categories_tree($pdo, (int)$cat['id']);
                $tree[] = $cat;
            }
        }

        return $tree;
    }
}