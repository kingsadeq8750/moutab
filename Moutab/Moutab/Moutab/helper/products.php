<?php
/**
 * helpers/products.php
 * توابع کمکی محصولات
 */

/* ═══════════════════════════════════════════════════════
   PRODUCT DETAIL PAGE
═══════════════════════════════════════════════════════ */

if (!function_exists('get_product_images')) {
    /**
     * گالری محصول — عکس اصلی + عکس‌های اضافی
     */
    function get_product_images(PDO $pdo, int $productId, string $mainImage = ''): array {
        $images = [];

        if ($mainImage !== '' && file_exists(__DIR__ . '/../' . $mainImage)) {
            $images[] = $mainImage;
        }

        try {
            $stmt = $pdo->prepare("
                SELECT image FROM product_images
                WHERE product_id = :pid
                ORDER BY sort_order ASC, id ASC
            ");
            $stmt->execute([':pid' => $productId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $img) {
                if ($img && file_exists(__DIR__ . '/../' . $img)) {
                    $images[] = $img;
                }
            }
        } catch (Exception $e) {}

        return $images;
    }
}

if (!function_exists('get_related_products')) {
    function get_related_products(PDO $pdo, int $productId, int $categoryId, int $limit = 6): array {
        try {
            $stmt = $pdo->prepare("
                SELECT p.id, p.title, p.slug, p.price, p.sale_price, p.image, p.badge, p.stock,
                       c.title AS cat_title
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                WHERE p.status = 1
                  AND p.id != :id
                  AND (:cid = 0 OR p.category_id = :cid)
                ORDER BY RAND()
                LIMIT :lim
            ");
            $stmt->bindValue(':id',  $productId,  PDO::PARAM_INT);
            $stmt->bindValue(':cid', $categoryId, PDO::PARAM_INT);
            $stmt->bindValue(':lim', $limit,      PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
}

if (!function_exists('get_product_rating')) {
    function get_product_rating(PDO $pdo, int $productId): array {
        try {
            $stmt = $pdo->prepare("
                SELECT ROUND(AVG(rating), 1) AS avg_rating,
                       COUNT(*) AS total
                FROM reviews
                WHERE product_id = :pid AND is_approved = 1
            ");
            $stmt->execute([':pid' => $productId]);
            $row = $stmt->fetch();
            return [
                'avg'   => (float)($row['avg_rating'] ?? 0),
                'count' => (int)($row['total'] ?? 0),
            ];
        } catch (Exception $e) {
            return ['avg' => 0, 'count' => 0];
        }
    }
}

if (!function_exists('get_product_reviews')) {
    function get_product_reviews(PDO $pdo, int $productId, int $limit = 10): array {
        try {
            $stmt = $pdo->prepare("
                SELECT customer_name, customer_title, rating, comment, created_at
                FROM reviews
                WHERE product_id = :pid AND is_approved = 1
                ORDER BY created_at DESC
                LIMIT :lim
            ");
            $stmt->bindValue(':pid', $productId, PDO::PARAM_INT);
            $stmt->bindValue(':lim', $limit,     PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
}

/* ═══════════════════════════════════════════════════════
   PRODUCTS LIST PAGE — فیلتر و صفحه‌بندی
═══════════════════════════════════════════════════════ */

if (!function_exists('get_products_filtered')) {
    function get_products_filtered(PDO $pdo, array $f = []): array {
        $where  = ["p.status = 1"];
        $params = [];

        if (!empty($f['cat_id'])) {
            $where[] = "p.category_id = :cid";
            $params[':cid'] = (int)$f['cat_id'];
        }
        if (!empty($f['min_price'])) {
            $where[] = "COALESCE(NULLIF(p.sale_price, 0), p.price) >= :minp";
            $params[':minp'] = (int)$f['min_price'];
        }
        if (!empty($f['max_price'])) {
            $where[] = "COALESCE(NULLIF(p.sale_price, 0), p.price) <= :maxp";
            $params[':maxp'] = (int)$f['max_price'];
        }
        if (!empty($f['search'])) {
            $where[] = "(p.title LIKE :q OR p.short_description LIKE :q2)";
            $params[':q']  = '%' . $f['search'] . '%';
            $params[':q2'] = '%' . $f['search'] . '%';
        }
        if (!empty($f['in_stock'])) {
            $where[] = "p.stock > 0";
        }
        if (!empty($f['on_sale'])) {
            $where[] = "p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price";
        }

        $sort = $f['sort'] ?? 'newest';
        switch ($sort) {
            case 'cheapest':
                $orderBy = "COALESCE(NULLIF(p.sale_price, 0), p.price) ASC";
                break;
            case 'expensive':
                $orderBy = "COALESCE(NULLIF(p.sale_price, 0), p.price) DESC";
                break;
            case 'popular':
                $orderBy = "p.is_featured DESC, p.id DESC";
                break;
            case 'name':
                $orderBy = "p.title ASC";
                break;
            case 'newest':
            default:
                $orderBy = "p.created_at DESC, p.id DESC";
                break;
        }

        $limit  = max(1, min(60, (int)($f['limit']  ?? 12)));
        $offset = max(0, (int)($f['offset'] ?? 0));

        $sql = "SELECT p.id, p.title, p.slug, p.price, p.sale_price,
                       p.image, p.badge, p.stock, p.is_featured, p.created_at,
                       c.title AS cat_title, c.slug AS cat_slug
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY $orderBy
                LIMIT $limit OFFSET $offset";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
}

if (!function_exists('count_products_filtered')) {
    function count_products_filtered(PDO $pdo, array $f = []): int {
        $where  = ["p.status = 1"];
        $params = [];

        if (!empty($f['cat_id'])) {
            $where[] = "p.category_id = :cid";
            $params[':cid'] = (int)$f['cat_id'];
        }
        if (!empty($f['min_price'])) {
            $where[] = "COALESCE(NULLIF(p.sale_price, 0), p.price) >= :minp";
            $params[':minp'] = (int)$f['min_price'];
        }
        if (!empty($f['max_price'])) {
            $where[] = "COALESCE(NULLIF(p.sale_price, 0), p.price) <= :maxp";
            $params[':maxp'] = (int)$f['max_price'];
        }
        if (!empty($f['search'])) {
            $where[] = "(p.title LIKE :q OR p.short_description LIKE :q2)";
            $params[':q']  = '%' . $f['search'] . '%';
            $params[':q2'] = '%' . $f['search'] . '%';
        }
        if (!empty($f['in_stock'])) {
            $where[] = "p.stock > 0";
        }
        if (!empty($f['on_sale'])) {
            $where[] = "p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price";
        }

        $sql = "SELECT COUNT(*) FROM products p WHERE " . implode(' AND ', $where);

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }
}

if (!function_exists('get_all_categories')) {
    function get_all_categories(PDO $pdo): array {
        static $cache = null;
        if ($cache !== null) return $cache;

        try {
            $stmt = $pdo->query("
                SELECT c.id, c.title, c.slug,
                       (SELECT COUNT(*) FROM products p
                        WHERE p.category_id = c.id AND p.status = 1) AS products_count
                FROM categories c
                WHERE c.status = 1
                ORDER BY c.sort_order ASC, c.id ASC
            ");
            $cache = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            $cache = [];
        }
        return $cache;
    }
}

if (!function_exists('get_price_range')) {
    function get_price_range(PDO $pdo): array {
        try {
            $row = $pdo->query("
                SELECT
                    MIN(COALESCE(NULLIF(sale_price, 0), price)) AS min_p,
                    MAX(COALESCE(NULLIF(sale_price, 0), price)) AS max_p
                FROM products WHERE status = 1
            ")->fetch();
            return [
                'min' => (int)($row['min_p'] ?? 0),
                'max' => (int)($row['max_p'] ?? 1000000),
            ];
        } catch (Exception $e) {
            return ['min' => 0, 'max' => 1000000];
        }
    }
}