<?php
/**
 * cron/update-rate.php — آپدیت خودکار نرخ دلار
 * مسیر: public_html/cron/update-rate.php
 *
 * Cron (هر ۱۵ دقیقه):
 *   *‌/15 * * * * /usr/bin/php /home/moutab/domains/moutab.ir/public_html/cron/update-rate.php
 *
 * یا از طریق URL + secret:
 *   https://moutab.ir/cron/update-rate.php?secret=YOUR_SECRET
 */

require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../helpers/exchange.php';

/* ─── احراز هویت (CLI یا secret) ─── */
$isCLI = (php_sapi_name() === 'cli');
$secret = $_GET['secret'] ?? '';

$validSecret = 'MoutabCron2025Secret'; // ← عوضش کن!

if (!$isCLI && $secret !== $validSecret) {
    http_response_code(403);
    die('Access denied');
}

header('Content-Type: text/plain; charset=utf-8');

echo "═══════════════════════════════════\n";
echo " آپدیت نرخ دلار — " . date('Y-m-d H:i:s') . "\n";
echo "═══════════════════════════════════\n\n";

/* ─── دریافت نرخ ─── */
$result = exchange_get_rate(true);

if ($result['rate'] > 0) {
    echo "✅ نرخ جدید: " . number_format($result['rate']) . " تومان\n";
    echo "📡 منبع: " . $result['source'] . "\n";
    echo "🕐 زمان: " . date('H:i:s', $result['ts']) . "\n";

    /* ─── اگه تغییر زیاد بود، لاگ کن ─── */
    try {
        $oldRate = (float)$pdo->query("SELECT value FROM settings WHERE `key` = 'usd_rate_prev' LIMIT 1")->fetchColumn();

        if ($oldRate > 0) {
            $change = round(($result['rate'] - $oldRate) / $oldRate * 100, 2);
            echo "📊 تغییر: " . ($change >= 0 ? '+' : '') . $change . "%\n";
        }

        /* ذخیره نرخ قبلی */
        $pdo->prepare("
            INSERT INTO settings (`key`, `value`) VALUES ('usd_rate_prev', :v)
            ON DUPLICATE KEY UPDATE `value` = :v2
        ")->execute([
            ':v'  => (string)$result['rate'],
            ':v2' => (string)$result['rate'],
        ]);
    } catch (Exception $e) {}

    /* ─── پاک کردن کش فایل قدیمی ─── */
    $cacheDir = __DIR__ . '/../cache';
    if (is_dir($cacheDir)) {
        array_map('unlink', glob($cacheDir . '/*.tmp'));
    }

    exit(0);
} else {
    echo "❌ خطا: نرخ از هیچ منبعی دریافت نشد.\n";
    exit(1);
}