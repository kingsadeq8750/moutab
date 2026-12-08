<?php
/**
 * admin/reports.php — گزارشات و آمار فروش
 * مسیر: public_html/admin/reports.php
 */
require_once __DIR__ . '/_bootstrap.php';
admin_require();

/* ═══════════════════════════════════════════════════════
   بازه زمانی
═══════════════════════════════════════════════════════ */
$range   = $_GET['range'] ?? '30days';
$from    = $_GET['from']  ?? '';
$to      = $_GET['to']    ?? '';

/* ─── تعیین بازه ─── */
$now = time();
switch ($range) {
    case 'today':
        $fromDate = date('Y-m-d 00:00:00');
        $toDate   = date('Y-m-d 23:59:59');
        $prevFrom = date('Y-m-d 00:00:00', strtotime('-1 day'));
        $prevTo   = date('Y-m-d 23:59:59', strtotime('-1 day'));
        $label    = 'امروز';
        break;
    case '7days':
        $fromDate = date('Y-m-d 00:00:00', strtotime('-6 days'));
        $toDate   = date('Y-m-d 23:59:59');
        $prevFrom = date('Y-m-d 00:00:00', strtotime('-13 days'));
        $prevTo   = date('Y-m-d 23:59:59', strtotime('-7 days'));
        $label    = '۷ روز اخیر';
        break;
    case '90days':
        $fromDate = date('Y-m-d 00:00:00', strtotime('-89 days'));
        $toDate   = date('Y-m-d 23:59:59');
        $prevFrom = date('Y-m-d 00:00:00', strtotime('-179 days'));
        $prevTo   = date('Y-m-d 23:59:59', strtotime('-90 days'));
        $label    = '۹۰ روز اخیر';
        break;
    case 'year':
        $fromDate = date('Y-01-01 00:00:00');
        $toDate   = date('Y-12-31 23:59:59');
        $prevFrom = date('Y-01-01 00:00:00', strtotime('-1 year'));
        $prevTo   = date('Y-12-31 23:59:59', strtotime('-1 year'));
        $label    = 'سال جاری';
        break;
    case 'custom':
        if ($from !== '' && $to !== '') {
            $fromDate = date('Y-m-d 00:00:00', strtotime(str_replace('/', '-', $from)));
            $toDate   = date('Y-m-d 23:59:59', strtotime(str_replace('/', '-', $to)));
            /* بازه قبلی به اندازه همون بازه */
            $diffSec  = strtotime($toDate) - strtotime($fromDate);
            $prevFrom = date('Y-m-d H:i:s', strtotime($fromDate) - $diffSec - 1);
            $prevTo   = date('Y-m-d H:i:s', strtotime($fromDate) - 1);
            $label    = 'بازه دلخواه';
        } else {
            $range = '30days';
            $fromDate = date('Y-m-d 00:00:00', strtotime('-29 days'));
            $toDate   = date('Y-m-d 23:59:59');
            $prevFrom = date('Y-m-d 00:00:00', strtotime('-59 days'));
            $prevTo   = date('Y-m-d 23:59:59', strtotime('-30 days'));
            $label    = '۳۰ روز اخیر';
        }
        break;
    case '30days':
    default:
        $range    = '30days';
        $fromDate = date('Y-m-d 00:00:00', strtotime('-29 days'));
        $toDate   = date('Y-m-d 23:59:59');
        $prevFrom = date('Y-m-d 00:00:00', strtotime('-59 days'));
        $prevTo   = date('Y-m-d 23:59:59', strtotime('-30 days'));
        $label    = '۳۰ روز اخیر';
        break;
}

/* ═══════════════════════════════════════════════════════
   توابع کمکی
═══════════════════════════════════════════════════════ */
function rp_count(PDO $pdo, string $sql, array $params = []): int {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) { return 0; }
}

function rp_sum(PDO $pdo, string $sql, array $params = []): float {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (float)($stmt->fetchColumn() ?: 0);
    } catch (Exception $e) { return 0; }
}

function rp_trend(float $current, float $previous): array {
    if ($previous <= 0) {
        return ['pct' => $current > 0 ? 100 : 0, 'dir' => $current > 0 ? 'up' : 'flat'];
    }
    $pct = round(($current - $previous) / $previous * 100, 1);
    if ($pct > 0) return ['pct' => $pct, 'dir' => 'up'];
    if ($pct < 0) return ['pct' => abs($pct), 'dir' => 'down'];
    return ['pct' => 0, 'dir' => 'flat'];
}

/* ═══════════════════════════════════════════════════════
   KPI — بازه فعلی
═══════════════════════════════════════════════════════ */
$paramsCurrent = [':f' => $fromDate, ':t' => $toDate];
$paramsPrev    = [':f' => $prevFrom, ':t' => $prevTo];

/* درآمد (سفارش‌های پرداخت‌شده به بعد) */
$revenue = rp_sum($pdo, "
    SELECT COALESCE(SUM(total_amount), 0) FROM orders
    WHERE created_at BETWEEN :f AND :t
      AND status IN ('paid','processing','shipped','delivered')
", $paramsCurrent);

$revenuePrev = rp_sum($pdo, "
    SELECT COALESCE(SUM(total_amount), 0) FROM orders
    WHERE created_at BETWEEN :f AND :t
      AND status IN ('paid','processing','shipped','delivered')
", $paramsPrev);

/* تعداد سفارش */
$orders = rp_count($pdo, "
    SELECT COUNT(*) FROM orders WHERE created_at BETWEEN :f AND :t
", $paramsCurrent);

$ordersPrev = rp_count($pdo, "
    SELECT COUNT(*) FROM orders WHERE created_at BETWEEN :f AND :t
", $paramsPrev);

/* میانگین ارزش سفارش */
$avgOrder = $orders > 0 ? (int)round($revenue / $orders) : 0;
$avgOrderPrev = $ordersPrev > 0 ? (int)round($revenuePrev / $ordersPrev) : 0;

/* کاربران جدید */
$newUsers = rp_count($pdo, "
    SELECT COUNT(*) FROM users WHERE created_at BETWEEN :f AND :t
", $paramsCurrent);

$newUsersPrev = rp_count($pdo, "
    SELECT COUNT(*) FROM users WHERE created_at BETWEEN :f AND :t
", $paramsPrev);

/* ═══════════════════════════════════════════════════════
   نمودار فروش (روزانه)
═══════════════════════════════════════════════════════ */
$salesChart = [];
try {
    $stmt = $pdo->prepare("
        SELECT DATE(created_at) AS d,
               COUNT(*) AS orders,
               COALESCE(SUM(CASE WHEN status IN ('paid','processing','shipped','delivered') THEN total_amount ELSE 0 END), 0) AS revenue
        FROM orders
        WHERE created_at BETWEEN :f AND :t
        GROUP BY DATE(created_at)
        ORDER BY d ASC
    ");
    $stmt->execute($paramsCurrent);
    $salesChart = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ساخت آرایه کامل بازه (روزهای خالی = 0) */
$chartLabels = [];
$chartRevenue = [];
$chartOrders = [];

$startTs = strtotime(date('Y-m-d', strtotime($fromDate)));
$endTs   = strtotime(date('Y-m-d', strtotime($toDate)));
$dayCount = (int)(($endTs - $startTs) / 86400) + 1;

if ($dayCount > 90) {
    /* برای بازه‌های طولانی: گروه‌بندی هفتگی */
    $chartLabels = [];
    $chartRevenue = [];
    $chartOrders = [];

    $weekStart = $startTs;
    while ($weekStart <= $endTs) {
        $weekEnd = min($weekStart + 7 * 86400 - 1, $endTs);

        $wRevenue = 0;
        $wOrders = 0;
        foreach ($salesChart as $row) {
            $rowTs = strtotime($row['d']);
            if ($rowTs >= $weekStart && $rowTs <= $weekEnd) {
                $wRevenue += (int)$row['revenue'];
                $wOrders  += (int)$row['orders'];
            }
        }

        $chartLabels[]  = date('m/d', $weekStart);
        $chartRevenue[] = $wRevenue;
        $chartOrders[]  = $wOrders;

        $weekStart += 7 * 86400;
    }
} else {
    /* روزانه */
    $map = [];
    foreach ($salesChart as $row) {
        $map[$row['d']] = $row;
    }

    for ($ts = $startTs; $ts <= $endTs; $ts += 86400) {
        $d = date('Y-m-d', $ts);
        $chartLabels[]  = date('m/d', $ts);
        $chartRevenue[] = isset($map[$d]) ? (int)$map[$d]['revenue'] : 0;
        $chartOrders[]  = isset($map[$d]) ? (int)$map[$d]['orders']  : 0;
    }
}

/* ═══════════════════════════════════════════════════════
   محصولات پرفروش
═══════════════════════════════════════════════════════ */
$topProducts = [];
try {
    $stmt = $pdo->prepare("
        SELECT oi.product_id, oi.product_title,
               SUM(oi.quantity) AS total_qty,
               SUM(oi.price * oi.quantity) AS total_revenue,
               p.image AS product_image, p.slug AS product_slug
        FROM order_items oi
        INNER JOIN orders o ON o.id = oi.order_id
        LEFT JOIN products p ON p.id = oi.product_id
        WHERE o.created_at BETWEEN :f AND :t
          AND o.status IN ('paid','processing','shipped','delivered')
        GROUP BY oi.product_id, oi.product_title
        ORDER BY total_qty DESC
        LIMIT 8
    ");
    $stmt->execute($paramsCurrent);
    $topProducts = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ═══════════════════════════════════════════════════════
   دسته‌بندی‌های پرفروش
═══════════════════════════════════════════════════════ */
$topCategories = [];
try {
    $stmt = $pdo->prepare("
        SELECT c.title AS cat_title,
               COUNT(DISTINCT o.id) AS orders_count,
               COALESCE(SUM(oi.price * oi.quantity), 0) AS revenue
        FROM order_items oi
        INNER JOIN orders o ON o.id = oi.order_id
        INNER JOIN products p ON p.id = oi.product_id
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE o.created_at BETWEEN :f AND :t
          AND o.status IN ('paid','processing','shipped','delivered')
        GROUP BY p.category_id, c.title
        ORDER BY revenue DESC
        LIMIT 6
    ");
    $stmt->execute($paramsCurrent);
    $topCategories = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {}

/* ═══════════════════════════════════════════════════════
   وضعیت سفارش‌ها در بازه
═══════════════════════════════════════════════════════ */
$statusDist = [];
try {
    $stmt = $pdo->prepare("
        SELECT status, COUNT(*) AS cnt
        FROM orders
        WHERE created_at BETWEEN :f AND :t
        GROUP BY status
    ");
    $stmt->execute($paramsCurrent);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
        $statusDist[$row['status']] = (int)$row['cnt'];
    }
} catch (Exception $e) {}

/* ═══════════════════════════════════════════════════════
   تجزیه و تحلیل KPI
═══════════════════════════════════════════════════════ */
$revTrend    = rp_trend($revenue, $revenuePrev);
$ordTrend    = rp_trend($orders, $ordersPrev);
$avgTrend    = rp_trend($avgOrder, $avgOrderPrev);
$userTrend   = rp_trend($newUsers, $newUsersPrev);

/* ═══════════════════════════════════════════════════════
   خروجی
═══════════════════════════════════════════════════════ */
$pageTitle = 'گزارشات و آمار';
include __DIR__ . '/_header.php';
?>

<!-- ═══════════════════════════════════════════════════════
     Chart.js CDN
═══════════════════════════════════════════════════════ -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<style>
/* ═══ Reports Specific ═══ */
.rp-range-tabs {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
  margin-bottom: 20px;
  padding: 6px;
  background: #fff;
  border-radius: 12px;
  border: 1px solid var(--ad-border);
}

.rp-range-tab {
  padding: 8px 16px;
  font-size: .82rem;
  font-weight: 700;
  color: var(--ad-muted);
  text-decoration: none;
  border-radius: 8px;
  transition: 0.2s;
  white-space: nowrap;
}

.rp-range-tab:hover {
  background: #f0f0f4;
  color: var(--ad-text);
}

.rp-range-tab.active {
  background: var(--ad-brand);
  color: #fff;
}

.rp-custom-range {
  display: flex;
  gap: 8px;
  align-items: center;
  margin-left: auto;
  flex-wrap: wrap;
}

.rp-custom-range input {
  height: 36px;
  padding: 0 12px;
  border: 1.5px solid var(--ad-border);
  border-radius: 8px;
  font-family: inherit;
  font-size: .82rem;
  outline: none;
  width: 120px;
  direction: ltr;
}

.rp-custom-range input:focus {
  border-color: var(--ad-brand);
}

.rp-custom-range button {
  height: 36px;
  padding: 0 14px;
  background: var(--ad-brand);
  color: #fff;
  border: 0;
  border-radius: 8px;
  font-family: inherit;
  font-size: .82rem;
  font-weight: 700;
  cursor: pointer;
}

/* KPI cards */
.rp-kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin-bottom: 24px;
}

.rp-kpi {
  background: #fff;
  border: 1px solid var(--ad-border);
  border-radius: 16px;
  padding: 20px;
  position: relative;
  overflow: hidden;
  transition: 0.25s;
}

.rp-kpi:hover {
  transform: translateY(-3px);
  box-shadow: 0 12px 24px -12px rgba(0, 0, 0, .12);
}

.rp-kpi::before {
  content: "";
  position: absolute;
  top: 0;
  right: 0;
  width: 4px;
  height: 100%;
  background: var(--ad-brand);
}

.rp-kpi.revenue::before { background: #27ae60; }
.rp-kpi.orders::before  { background: #3498db; }
.rp-kpi.avg::before     { background: #f39c12; }
.rp-kpi.users::before   { background: #9b59b6; }

.rp-kpi-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 12px;
}

.rp-kpi-label {
  font-size: .78rem;
  color: var(--ad-muted);
  font-weight: 600;
}

.rp-kpi-icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: #faf5f8;
  font-size: 1.1rem;
}

.rp-kpi-value {
  font-size: 1.6rem;
  font-weight: 900;
  color: var(--ad-text);
  font-feature-settings: "ss02";
  line-height: 1.1;
  margin-bottom: 8px;
}

.rp-kpi-value small {
  font-size: .68rem;
  font-weight: 500;
  color: var(--ad-muted);
  margin-right: 4px;
}

.rp-kpi-trend {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: .74rem;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 999px;
}

.rp-kpi-trend.up {
  background: #e8f8ee;
  color: #1a7a3f;
}

.rp-kpi-trend.down {
  background: #fee;
  color: #c0392b;
}

.rp-kpi-trend.flat {
  background: #f0f0f4;
  color: var(--ad-muted);
}

/* Charts */
.rp-charts-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 16px;
  margin-bottom: 20px;
}

.rp-chart-card {
  background: #fff;
  border: 1px solid var(--ad-border);
  border-radius: 16px;
  padding: 20px;
}

.rp-chart-title {
  font-size: .95rem;
  font-weight: 800;
  color: var(--ad-text);
  margin: 0 0 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.rp-chart-title small {
  font-size: .72rem;
  color: var(--ad-muted);
  font-weight: 500;
}

.rp-chart-wrap {
  position: relative;
  height: 280px;
}

.rp-chart-wrap-sm {
  position: relative;
  height: 260px;
}

/* Top products */
.rp-top-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.rp-top-item {
  display: grid;
  grid-template-columns: 44px 1fr auto;
  gap: 12px;
  align-items: center;
  padding: 10px;
  border-radius: 10px;
  transition: 0.2s;
}

.rp-top-item:hover {
  background: #fafafa;
}

.rp-top-rank {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: #faf5f8;
  font-weight: 900;
  color: var(--ad-brand);
  font-size: 1rem;
  flex-shrink: 0;
  overflow: hidden;
}

.rp-top-rank img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  padding: 4px;
  background: #fff;
}

.rp-top-rank.r1 { background: linear-gradient(135deg, #ffd700, #ffb300); color: #fff; }
.rp-top-rank.r2 { background: linear-gradient(135deg, #c0c0c0, #a0a0a0); color: #fff; }
.rp-top-rank.r3 { background: linear-gradient(135deg, #cd7f32, #a05a1f); color: #fff; }

.rp-top-info { min-width: 0; }

.rp-top-name {
  font-size: .84rem;
  font-weight: 700;
  color: var(--ad-text);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-bottom: 4px;
}

.rp-top-meta {
  font-size: .72rem;
  color: var(--ad-muted);
  font-feature-settings: "ss02";
}

.rp-top-revenue {
  font-weight: 800;
  color: var(--ad-brand);
  font-size: .86rem;
  font-feature-settings: "ss02";
  white-space: nowrap;
}

.rp-top-revenue small {
  font-size: .66rem;
  font-weight: 500;
  color: var(--ad-muted);
}

/* Table */
.rp-table-wrap {
  overflow-x: auto;
  margin: 0 -20px;
  padding: 0 20px;
}

.rp-status-badge {
  display: inline-block;
  padding: 3px 10px 4px;
  border-radius: 999px;
  font-size: .72rem;
  font-weight: 700;
}

/* Empty */
.rp-empty {
  text-align: center;
  padding: 40px 20px;
  color: var(--ad-muted);
}

.rp-empty .icon {
  font-size: 2.5rem;
  opacity: .3;
  margin-bottom: 12px;
}

/* Responsive */
@media (max-width: 1100px) {
  .rp-kpi-grid {
    grid-template-columns: repeat(2, 1fr);
  }
  .rp-charts-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .rp-kpi-grid {
    grid-template-columns: 1fr;
    gap: 10px;
  }
  .rp-kpi { padding: 16px; }
  .rp-kpi-value { font-size: 1.35rem; }
  .rp-chart-wrap { height: 220px; }
  .rp-chart-wrap-sm { height: 220px; }
  .rp-custom-range {
    width: 100%;
    margin-left: 0;
    margin-top: 8px;
  }
  .rp-custom-range input { width: 100px; }
}
</style>

<!-- ═══════════════════════════════════════════════════════
     انتخاب بازه زمانی
═══════════════════════════════════════════════════════ -->
<div class="rp-range-tabs">
    <a href="?range=today"   class="rp-range-tab <?= $range === 'today'   ? 'active' : '' ?>">امروز</a>
    <a href="?range=7days"   class="rp-range-tab <?= $range === '7days'   ? 'active' : '' ?>">۷ روز</a>
    <a href="?range=30days"  class="rp-range-tab <?= $range === '30days'  ? 'active' : '' ?>">۳۰ روز</a>
    <a href="?range=90days"  class="rp-range-tab <?= $range === '90days'  ? 'active' : '' ?>">۹۰ روز</a>
    <a href="?range=year"    class="rp-range-tab <?= $range === 'year'    ? 'active' : '' ?>">سال</a>

    <form method="get" class="rp-custom-range">
        <input type="hidden" name="range" value="custom">
        <input type="text" name="from" value="<?= htmlspecialchars($from, ENT_QUOTES, 'UTF-8') ?>" placeholder="از: 1404/01/01">
        <input type="text" name="to"   value="<?= htmlspecialchars($to,   ENT_QUOTES, 'UTF-8') ?>" placeholder="تا: 1404/12/29">
        <button type="submit">اعمال</button>
    </form>
</div>

<!-- ═══════════════════════════════════════════════════════
     KPI Cards
═══════════════════════════════════════════════════════ -->
<div class="rp-kpi-grid">

    <!-- درآمد -->
    <div class="rp-kpi revenue">
        <div class="rp-kpi-head">
            <div class="rp-kpi-label">درآمد (<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>)</div>
            <div class="rp-kpi-icon">💰</div>
        </div>
        <div class="rp-kpi-value">
            <?= number_format($revenue) ?>
            <small>تومان</small>
        </div>
        <span class="rp-kpi-trend <?= $revTrend['dir'] ?>">
            <?php if ($revTrend['dir'] === 'up'): ?>▲<?php elseif ($revTrend['dir'] === 'down'): ?>▼<?php else: ?>•<?php endif; ?>
            <?= number_format($revTrend['pct'], 1) ?>%
            نسبت به بازه قبل
        </span>
    </div>

    <!-- سفارش‌ها -->
    <div class="rp-kpi orders">
        <div class="rp-kpi-head">
            <div class="rp-kpi-label">تعداد سفارش</div>
            <div class="rp-kpi-icon">🛒</div>
        </div>
        <div class="rp-kpi-value">
            <?= number_format($orders) ?>
            <small>سفارش</small>
        </div>
        <span class="rp-kpi-trend <?= $ordTrend['dir'] ?>">
            <?php if ($ordTrend['dir'] === 'up'): ?>▲<?php elseif ($ordTrend['dir'] === 'down'): ?>▼<?php else: ?>•<?php endif; ?>
            <?= number_format($ordTrend['pct'], 1) ?>%
            نسبت به بازه قبل
        </span>
    </div>

    <!-- میانگین سفارش -->
    <div class="rp-kpi avg">
        <div class="rp-kpi-head">
            <div class="rp-kpi-label">میانگین ارزش سفارش</div>
            <div class="rp-kpi-icon">📊</div>
        </div>
        <div class="rp-kpi-value">
            <?= number_format($avgOrder) ?>
            <small>تومان</small>
        </div>
        <span class="rp-kpi-trend <?= $avgTrend['dir'] ?>">
            <?php if ($avgTrend['dir'] === 'up'): ?>▲<?php elseif ($avgTrend['dir'] === 'down'): ?>▼<?php else: ?>•<?php endif; ?>
            <?= number_format($avgTrend['pct'], 1) ?>%
            نسبت به بازه قبل
        </span>
    </div>

    <!-- کاربران جدید -->
    <div class="rp-kpi users">
        <div class="rp-kpi-head">
            <div class="rp-kpi-label">کاربران جدید</div>
            <div class="rp-kpi-icon">👥</div>
        </div>
        <div class="rp-kpi-value">
            <?= number_format($newUsers) ?>
            <small>نفر</small>
    