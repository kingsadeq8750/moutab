<?php
/**
 * helpers/price.php — توابع قیمت دلاری/تومانی
 * مسیر: public_html/helpers/price.php
 */

/* ═══════════════════════════════════════════════════════
   GET RATE
═══════════════════════════════════════════════════════ */
if (!function_exists('price_get_rate')) {
    function price_get_rate(): float {
        global $pdo;
        static $rate = null;

        if ($rate !== null) return $rate;

        try {
            $stmt = $pdo->prepare("SELECT value FROM settings WHERE `key` = 'usd_rate' LIMIT 1");
            $stmt->execute();
            $v = $stmt->fetchColumn();
            $rate = $v ? (float)$v : 0;
        } catch (Exception $e) {
            $rate = 0;
        }

        /* اگه نرخ صفره، از API بگیر */
        if ($rate <= 0 && function_exists('exchange_get_rate')) {
            $result = exchange_get_rate();
            $rate = $result['rate'] ?? 0;
        }

        return $rate;
    }
}

if (!function_exists('price_get_margin')) {
    function price_get_margin(): float {
        global $pdo;
        static $margin = null;

        if ($margin !== null) return $margin;

        try {
            $stmt = $pdo->prepare("SELECT value FROM settings WHERE `key` = 'usd_margin_percent' LIMIT 1");
            $stmt->execute();
            $v = $stmt->fetchColumn();
            $margin = $v ? (float)$v : 0;
        } catch (Exception $e) {
            $margin = 0;
        }

        return $margin;
    }
}

/* ═══════════════════════════════════════════════════════
   CONVERT
═══════════════════════════════════════════════════════ */
if (!function_exists('usd_to_toman')) {
    /**
     * تبدیل دلار به تومان با حاشیه سود
     *
     * @param float $usd
     * @param bool $applyMargin
     * @return int تومان (رند شده به 1000)
     */
    function usd_to_toman(float $usd, bool $applyMargin = true): int {
        if ($usd <= 0) return 0;

        $rate = price_get_rate();
        if ($rate <= 0) return 0;

        $toman = $usd * $rate;

        if ($applyMargin) {
            $margin = price_get_margin();
            if ($margin > 0) {
                $toman = $toman * (1 + $margin / 100);
            }
        }

        /* رند به نزدیک‌ترین هزار */
        return (int)(round($toman / 1000) * 1000);
    }
}

/* ═══════════════════════════════════════════════════════
   PRODUCT PRICE HELPERS
═══════════════════════════════════════════════════════ */
if (!function_exists('product_price_final')) {
    /**
     * قیمت نهایی محصول به تومان (با احتساب تخفیف)
     *
     * @param array $product
     * @return array{final:int, old:int, has_sale:bool, discount:int}
     */
    function product_price_final(array $product): array {
        $mode = price_get_mode();

        /* ─── حالت USD ─── */
        if ($mode === 'usd' && !empty($product['price_usd'])) {
            $priceUsd = (float)$product['price_usd'];
            $saleUsd  = !empty($product['sale_price_usd']) ? (float)$product['sale_price_usd'] : 0;

            $hasSale = $saleUsd > 0 && $saleUsd < $priceUsd;

            $finalUsd = $hasSale ? $saleUsd : $priceUsd;
            $oldUsd   = $hasSale ? $priceUsd : 0;

            $finalToman = usd_to_toman($finalUsd);
            $oldToman   = $oldUsd > 0 ? usd_to_toman($oldUsd) : 0;

            $discount = 0;
            if ($oldToman > 0 && $finalToman < $oldToman) {
                $discount = (int)round(($oldToman - $finalToman) / $oldToman * 100);
            }

            return [
                'final'    => $finalToman,
                'old'      => $oldToman,
                'has_sale' => $hasSale,
                'discount' => $discount,
            ];
        }

        /* ─── حالت Toman (fallback) ─── */
        $price = (int)($product['price'] ?? 0);
        $sale  = (int)($product['sale_price'] ?? 0);

        $hasSale = $sale > 0 && $sale < $price;
        $final   = $hasSale ? $sale : $price;
        $old     = $hasSale ? $price : 0;

        $discount = 0;
        if ($old > 0 && $final < $old) {
            $discount = (int)round(($old - $final) / $old * 100);
        }

        return [
            'final'    => $final,
            'old'      => $old,
            'has_sale' => $hasSale,
            'discount' => $discount,
        ];
    }
}

if (!function_exists('price_get_mode')) {
    function price_get_mode(): string {
        global $pdo;
        static $mode = null;

        if ($mode !== null) return $mode;

        try {
            $stmt = $pdo->prepare("SELECT value FROM settings WHERE `key` = 'price_mode' LIMIT 1");
            $stmt->execute();
            $v = $stmt->fetchColumn();
            $mode = $v ?: 'toman';
        } catch (Exception $e) {
            $mode = 'toman';
        }

        return $mode;
    }
}

if (!function_exists('price_set_mode')) {
    function price_set_mode(string $mode): void {
        global $pdo;
        if (!in_array($mode, ['toman', 'usd'], true)) return;
        try {
            $pdo->prepare("
                INSERT INTO settings (`key`, `value`) VALUES ('price_mode', :v)
                ON DUPLICATE KEY UPDATE `value` = :v2
            ")->execute([':v' => $mode, ':v2' => $mode]);
        } catch (Exception $e) {}
    }
}

/* ═══════════════════════════════════════════════════════
   FORMAT HELPERS
═══════════════════════════════════════════════════════ */
if (!function_exists('format_toman')) {
    function format_toman(int $toman): string {
        return number_format($toman) . ' تومان';
    }
}

if (!function_exists('format_usd')) {
    function format_usd(float $usd): string {
        return '$' . number_format($usd, 2);
    }
}

/* ═══════════════════════════════════════════════════════
   CONVERT EXISTING TOMAN TO USD (Migration)
═══════════════════════════════════════════════════════ */
if (!function_exists('convert_toman_to_usd')) {
    /**
     * تبدیل قیمت‌های تومانی موجود به دلاری
     * یک‌بار برای Migration استفاده می‌شه
     */
    function convert_toman_to_usd(PDO $pdo, float $rate = 0, float $margin = 0): array {
        if ($rate <= 0) $rate = price_get_rate();
        if ($rate <= 0) {
            return ['ok' => false, 'error' => 'نرخ دلار نامعتبر است'];
        }

        $divisor = $rate * (1 + $margin / 100);

        try {
            $rows = $pdo->query("
                SELECT id, price, sale_price FROM products WHERE price > 0
            ")->fetchAll(PDO::FETCH_ASSOC);

            $count = 0;
            $stmt = $pdo->prepare("
                UPDATE products
                SET price_usd = :pu, sale_price_usd = :su
                WHERE id = :id
            ");

            foreach ($rows as $r) {
                $priceUsd = round((int)$r['price'] / $divisor, 2);
                $saleUsd  = !empty($r['sale_price']) && (int)$r['sale_price'] > 0
                          ? round((int)$r['sale_price'] / $divisor, 2)
                          : null;

                $stmt->execute([
                    ':pu' => $priceUsd,
                    ':su' => $saleUsd,
                    ':id' => (int)$r['id'],
                ]);
                $count++;
            }

            return ['ok' => true, 'converted' => $count];
        } catch (Exception $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}