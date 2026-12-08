<?php
/**
 * helpers/account.php
 * توابع کمکی پنل کاربری
 */

if (!function_exists('get_user_stats')) {
    function get_user_stats(PDO $pdo, int $userId): array {
        $stats = [
            'orders_count'   => 0,
            'pending_orders' => 0,
            'total_spent'    => 0,
            'total_saved'    => 0,
            'last_order_at'  => null,
        ];

        try {
            $stmt = $pdo->prepare("
                SELECT
                    COUNT(*) AS orders_count,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_orders,
                    COALESCE(SUM(total_amount), 0) AS total_spent,
                    MAX(created_at) AS last_order_at
                FROM orders
                WHERE user_id = :uid
            ");
            $stmt->execute([':uid' => $userId]);
            $row = $stmt->fetch();
            if ($row) {
                $stats['orders_count']   = (int)$row['orders_count'];
                $stats['pending_orders'] = (int)$row['pending_orders'];
                $stats['total_spent']    = (int)$row['total_spent'];
                $stats['last_order_at']  = $row['last_order_at'];
            }
        } catch (Exception $e) {}

        return $stats;
    }
}

if (!function_exists('get_user_orders')) {
    function get_user_orders(PDO $pdo, int $userId, int $limit = 20, int $offset = 0): array {
        try {
            $stmt = $pdo->prepare("
                SELECT id, order_code, total_amount, status, created_at
                FROM orders
                WHERE user_id = :uid
                ORDER BY created_at DESC
                LIMIT :lim OFFSET :off
            ");
            $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':lim', $limit,  PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
}

if (!function_exists('get_order_items')) {
    function get_order_items(PDO $pdo, int $orderId): array {
        try {
            $stmt = $pdo->prepare("
                SELECT * FROM order_items WHERE order_id = :oid
            ");
            $stmt->execute([':oid' => $orderId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
}

if (!function_exists('order_status_fa')) {
    function order_status_fa(string $status): array {
        $map = [
            'pending'   => ['label' => 'در انتظار پرداخت', 'color' => '#f39c12', 'bg' => '#fff5e1'],
            'paid'      => ['label' => 'پرداخت شده',       'color' => '#1a7a3f', 'bg' => '#e8f8ee'],
            'processing'=> ['label' => 'در حال آماده‌سازی','color' => '#2980b9', 'bg' => '#e3f0f8'],
            'shipped'   => ['label' => 'ارسال شده',        'color' => '#3498db', 'bg' => '#e3f0fa'],
            'delivered' => ['label' => 'تحویل داده شده',   'color' => '#16a085', 'bg' => '#d9f2ec'],
            'cancelled' => ['label' => 'لغو شده',          'color' => '#c0392b', 'bg' => '#fee'],
            'failed'    => ['label' => 'ناموفق',           'color' => '#c0392b', 'bg' => '#fee'],
        ];
        return $map[$status] ?? ['label' => $status, 'color' => '#7a7080', 'bg' => '#f0f0f0'];
    }
}

if (!function_exists('format_date_fa')) {
    function format_date_fa(string $datetime): string {
        if (!$datetime) return '-';
        try {
            $d = new DateTime($datetime);
            $months = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور',
                       'مهر','آبان','آذر','دی','بهمن','اسفند'];
            return $d->format('d') . ' ' . $months[(int)$d->format('n') - 1] . ' ' . $d->format('Y');
        } catch (Exception $e) {
            return $datetime;
        }
    }
}

if (!function_exists('get_user_addresses')) {
    function get_user_addresses(PDO $pdo, int $userId): array {
        try {
            $stmt = $pdo->prepare("
                SELECT * FROM user_addresses
                WHERE user_id = :uid
                ORDER BY is_default DESC, id DESC
            ");
            $stmt->execute([':uid' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
}