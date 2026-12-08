<?php
/**
 * helpers/exchange.php — دریافت نرخ لحظه‌ای دلار
 * مسیر: public_html/helpers/exchange.php
 *
 * منابع (به ترتیب اولویت):
 *   1. Nobitex (USDT/IRT) — رایگان، بدون کلید
 *   2. Wallex (USDT/IRT) — رایگان، بدون کلید
 *   3. Navasan — نیاز به کلید API (اختیاری)
 */

/* ═══════════════════════════════════════════════════════
   کش (فایل)
═══════════════════════════════════════════════════════ */
if (!function_exists('exchange_cache_path')) {
    function exchange_cache_path(): string {
        $dir = __DIR__ . '/../cache';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        return $dir . '/usd_rate.json';
    }
}

if (!function_exists('exchange_get_rate')) {
    /**
     * دریافت نرخ دلار (با کش)
     *
     * @param bool $forceRefresh نادیده گرفتن کش
     * @return array{rate:float, source:string, ts:int}
     */
    function exchange_get_rate(bool $forceRefresh = false): array {
        global $pdo;

        $cachePath = exchange_cache_path();
        $cacheTTL  = 300; /* 5 دقیقه */

        /* ─── چک کش فایل ─── */
        if (!$forceRefresh && file_exists($cachePath)) {
            $raw = @file_get_contents($cachePath);
            $data = $raw ? json_decode($raw, true) : null;
            if ($data && !empty($data['rate']) && !empty($data['ts'])
                && (time() - $data['ts']) < $cacheTTL) {
                return $data;
            }
        }

        /* ─── دریافت از منابع ─── */
        $result = exchange_fetch_from_sources();

        if ($result['rate'] > 0) {
            /* ذخیره در کش */
            @file_put_contents($cachePath, json_encode($result));

            /* ذخیره در DB */
            try {
                $pdo->prepare("
                    INSERT INTO settings (`key`, `value`) VALUES ('usd_rate', :v)
                    ON DUPLICATE KEY UPDATE `value` = :v2, updated_at = NOW()
                ")->execute([
                    ':v'  => (string)$result['rate'],
                    ':v2' => (string)$result['rate'],
                ]);

                $pdo->prepare("
                    INSERT INTO settings (`key`, `value`) VALUES ('usd_rate_source', :v)
                    ON DUPLICATE KEY UPDATE `value` = :v2
                ")->execute([
                    ':v'  => $result['source'],
                    ':v2' => $result['source'],
                ]);

                $pdo->prepare("
                    INSERT INTO settings (`key`, `value`) VALUES ('usd_rate_updated_at', :v)
                    ON DUPLICATE KEY UPDATE `value` = :v2
                ")->execute([
                    ':v'  => date('Y-m-d H:i:s'),
                    ':v2' => date('Y-m-d H:i:s'),
                ]);
            } catch (Exception $e) {}
        }

        return $result;
    }
}

/* ═══════════════════════════════════════════════════════
   تلاش همه منابع
═══════════════════════════════════════════════════════ */
if (!function_exists('exchange_fetch_from_sources')) {
    function exchange_fetch_from_sources(): array {
        /* ۱. Nobitex */
        $rate = exchange_fetch_nobitex();
        if ($rate > 0) {
            return ['rate' => $rate, 'source' => 'nobitex', 'ts' => time()];
        }

        /* ۲. Wallex */
        $rate = exchange_fetch_wallex();
        if ($rate > 0) {
            return ['rate' => $rate, 'source' => 'wallex', 'ts' => time()];
        }

        /* ۳. Fallback: مقدار دستی */
        global $pdo;
        try {
            $v = $pdo->query("SELECT value FROM settings WHERE `key` = 'usd_rate_manual' LIMIT 1")
                ->fetchColumn();
            if ($v && (float)$v > 0) {
                return ['rate' => (float)$v, 'source' => 'manual_fallback', 'ts' => time()];
            }
        } catch (Exception $e) {}

        return ['rate' => 0, 'source' => 'none', 'ts' => time()];
    }
}

/* ═══════════════════════════════════════════════════════
   NOBITEX (USDT/IRT)
═══════════════════════════════════════════════════════ */
if (!function_exists('exchange_fetch_nobitex')) {
    function exchange_fetch_nobitex(): float {
        $url = 'https://api.nobitex.ir/v2/orderbook/USDTIRT';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; Moutab/1.0)',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err      = curl_error($ch);
        curl_close($ch);

        if ($err || $httpCode !== 200) return 0;

        $data = json_decode($response, true);
        if (!$data || empty($data['lastTradePrice'])) return 0;

        /* Nobitex به ریال برمی‌گردونه → تومان */
        $toman = (float)$data['lastTradePrice'] / 10;

        /* اعتبارسنجی: نرخ باید بین ۱۰ هزار و ۱۰ میلیون باشه */
        if ($toman < 10000 || $toman > 10000000) return 0;

        return $toman;
    }
}

/* ═══════════════════════════════════════════════════════
   WALLEX (USDT/IRT)
═══════════════════════════════════════════════════════ */
if (!function_exists('exchange_fetch_wallex')) {
    function exchange_fetch_wallex(): float {
        $url = 'https://api.wallex.ir/v1/markets';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; Moutab/1.0)',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err      = curl_error($ch);
        curl_close($ch);

        if ($err || $httpCode !== 200) return 0;

        $data = json_decode($response, true);
        if (!$data || empty($data['result']['symbols'])) return 0;

        $usdt = $data['result']['symbols']['USDTTMN'] ?? null;
        if (!$usdt || empty($usdt['stats']['lastPrice'])) return 0;

        $toman = (float)$usdt['stats']['lastPrice'];

        if ($toman < 10000 || $toman > 10000000) return 0;

        return $toman;
    }
}

/* ═══════════════════════════════════════════════════════
   NAVASAN (اختیاری — نیاز به کلید)
═══════════════════════════════════════════════════════ */
if (!function_exists('exchange_fetch_navasan')) {
    function exchange_fetch_navasan(): float {
        global $pdo;

        try {
            $apiKey = $pdo->query("SELECT value FROM settings WHERE `key` = 'navasan_api_key' LIMIT 1")
                ->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }

        if (empty($apiKey)) return 0;

        $url = 'https://api.navasan.tech/latest/?api_key=' . urlencode($apiKey) . '&item=usd_sell';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);
        if (!$data || empty($data['usd_sell']['value'])) return 0;

        return (float)$data['usd_sell']['value'];
    }
}