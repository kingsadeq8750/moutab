<?php
/**
 * helpers/coupon.php — توابع کد تخفیف
 */

if (!function_exists('coupon_normalize')) {
    /**
     * نرمال‌سازی کد (حذف فاصله، uppercase)
     */
    function coupon_normalize(string $code): string {
        return strtoupper(trim(preg_replace('/\s+/', '', $code)));
    }
}

if (!function_exists('coupon_find')) {
    /**
     * پیدا کردن کد تخفیف با اعتبارسنجی کامل
     * @return array{valid:bool, reason?:string, coupon?:array}
     */
    function coupon_find(PDO $pdo, string $code, int $subtotal = 0): array {
        $code = coupon_normalize($code);

        if ($code === '' || strlen($code) < 3) {
            return ['valid' => false, 'reason' => 'کد تخفیف نامعتبر است'];
        }

        try {
            $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = :c LIMIT 1");
            $stmt->execute([':c' => $code]);
            $c = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return ['valid' => false, 'reason' => 'خطا در بررسی کد تخفیف'];
        }

        if (!$c) {
            return ['valid' => false, 'reason' => 'کد تخفیف یافت نشد'];
        }

        if ((int)$c['is_active'] !== 1) {
            return ['valid' => false, 'reason' => 'این کد تخفیف غیرفعال شده است'];
        }

        if (!empty($c['expires_at']) && strtotime($c['expires_at']) < time()) {
            return ['valid' => false, 'reason' => 'این کد تخفیف منقضی شده است'];
        }

        if ((int)$c['usage_limit'] > 0 && (int)$c['used_count'] >= (int)$c['usage_limit']) {
            return ['valid' => false, 'reason' => 'ظرفیت استفاده از این کد تکمیل شده است'];
        }

        if ($subtotal > 0 && (int)$c['min_amount'] > 0 && $subtotal < (int)$c['min_amount']) {
            $min = number_format((int)$c['min_amount']);
            return ['valid' => false, 'reason' => "حداقل مبلغ سبد برای این کد {$min} تومان است"];
        }

        return ['valid' => true, 'coupon' => $c];
    }
}

if (!function_exists('coupon_calculate')) {
    /**
     * محاسبه مبلغ تخفیف
     */
    function coupon_calculate(array $coupon, int $subtotal): int {
        $value = (int)$coupon['value'];

        if ($coupon['type'] === 'percent') {
            $discount = (int)floor($subtotal * $value / 100);
            $max = (int)($coupon['max_discount'] ?? 0);
            if ($max > 0 && $discount > $max) {
                $discount = $max;
            }
        } else {
            $discount = $value;
        }

        if ($discount > $subtotal) {
            $discount = $subtotal;
        }

        return max(0, $discount);
    }
}

if (!function_exists('coupon_apply_session')) {
    /**
     * ذخیره کد تخفیف در session
     */
    function coupon_apply_session(string $code): void {
        $_SESSION['cart_coupon'] = coupon_normalize($code);
    }
}

if (!function_exists('coupon_clear_session')) {
    function coupon_clear_session(): void {
        unset($_SESSION['cart_coupon']);
    }
}

if (!function_exists('coupon_get_session')) {
    function coupon_get_session(): string {
        return $_SESSION['cart_coupon'] ?? '';
    }
}

if (!function_exists('coupon_mark_used')) {
    /**
     * ثبت استفاده از کد
     */
    function coupon_mark_used(PDO $pdo, int $couponId, ?int $userId, ?string $phone, ?int $orderId): void {
        try {
            $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = :id")
                ->execute([':id' => $couponId]);

            $pdo->prepare("
                INSERT INTO coupon_uses (coupon_id, user_id, phone, order_id)
                VALUES (:cid, :uid, :ph, :oid)
            ")->execute([
                ':cid' => $couponId,
                ':uid' => $userId,
                ':ph'  => $phone,
                ':oid' => $orderId,
            ]);
        } catch (Exception $e) {
            // نادیده بگیر
        }
    }
}

if (!function_exists('coupon_can_user_use')) {
    /**
     * چک کن کاربر قبلاً از این کد استفاده کرده یا نه
     */
    function coupon_can_user_use(PDO $pdo, array $coupon, ?int $userId, ?string $phone): bool {
        $limit = (int)($coupon['usage_limit_per_user'] ?? 0);
        if ($limit <= 0) return true;

        try {
            $where = [];
            $params = [':cid' => (int)$coupon['id']];

            if ($userId) {
                $where[] = "user_id = :uid";
                $params[':uid'] = $userId;
            }
            if ($phone) {
                $where[] = "phone = :ph";
                $params[':ph'] = $phone;
            }
            if (empty($where)) return true;

            $sql = "SELECT COUNT(*) FROM coupon_uses WHERE coupon_id = :cid AND (" . implode(' OR ', $where) . ")";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $used = (int)$stmt->fetchColumn();

            return $used < $limit;
        } catch (Exception $e) {
            return true;
        }
    }
}