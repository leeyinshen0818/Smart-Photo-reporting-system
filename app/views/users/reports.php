<?php
/**
 * Sales Reports: filter bar, three KPI cards (Total, Cash, QR), sales trend chart,
 * "What was sold" (scrolling box) and the category summary.
 * Existing figures ($totalSales, $cashSales, $qrSales, $categorySales, $productSales, $dailyBreakdown,
 * $monthlyTotals) are shown with the same formatting as before.
 *
 * @var string $reportType   daily|monthly|annual (validated by the controller)
 * @var string $selectedDate Y-m-d (validated and range-checked by the controller)
 * @var array  $range        firstDate, today, years (with sales, newest first), months ('Y-m', newest first)
 */
$esc = function ($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};

// ---------- Period, labels and navigation (plain links through the server's validation) ----------
$ts = strtotime($selectedDate);
$todayTs = strtotime($range['today']);
$firstTs = strtotime($range['firstDate']);
$typeLabels = ['daily' => 'Daily', 'monthly' => 'Monthly', 'annual' => 'Annual'];
$typeLabel = $typeLabels[$reportType] ?? 'Daily';
$periodLabel = $reportType === 'monthly' ? date('F Y', $ts) : ($reportType === 'annual' ? date('Y', $ts) : date('D, j M Y', $ts));
$unitWord = $reportType === 'monthly' ? 'month' : ($reportType === 'annual' ? 'year' : 'day');

$reportLink = function ($type, $t) {
    if ($type === 'monthly') {
        return '/reports?report_type=monthly&year=' . date('Y', $t) . '&month=' . date('m', $t);
    }
    if ($type === 'annual') {
        return '/reports?report_type=annual&date=' . date('Y', $t);
    }
    return '/reports?report_type=daily&date=' . date('Y-m-d', $t);
};

// Previous / next never go before the first period with sales or after the current period.
if ($reportType === 'monthly') {
    $prevTs = mktime(0, 0, 0, (int) date('n', $ts) - 1, 1, (int) date('Y', $ts));
    $nextTs = mktime(0, 0, 0, (int) date('n', $ts) + 1, 1, (int) date('Y', $ts));
    $hasPrev = date('Y-m', $prevTs) >= date('Y-m', $firstTs);
    $hasNext = date('Y-m', $nextTs) <= date('Y-m', $todayTs);
    $isCurrent = date('Y-m', $ts) === date('Y-m', $todayTs);
} elseif ($reportType === 'annual') {
    $prevTs = mktime(0, 0, 0, 1, 1, (int) date('Y', $ts) - 1);
    $nextTs = mktime(0, 0, 0, 1, 1, (int) date('Y', $ts) + 1);
    $hasPrev = date('Y', $prevTs) >= date('Y', $firstTs);
    $hasNext = date('Y', $nextTs) <= date('Y', $todayTs);
    $isCurrent = date('Y', $ts) === date('Y', $todayTs);
} else {
    $prevTs = strtotime('-1 day', $ts);
    $nextTs = strtotime('+1 day', $ts);
    $hasPrev = $prevTs >= $firstTs;
    $hasNext = $nextTs <= $todayTs;
    $isCurrent = $ts === $todayTs;
}

// "View" choices. A bigger unit keeps the period that contains the viewed date;
// a smaller unit opens the latest one inside it (never after today or before the first sale).
$periodEndTs = $reportType === 'monthly' ? strtotime(date('Y-m-t', $ts))
    : ($reportType === 'annual' ? strtotime(date('Y-12-31', $ts)) : $ts);
$targetTs = max($firstTs, min($periodEndTs, $todayTs));
$viewLinks = [
    'daily' => ['Day', $reportLink('daily', $targetTs)],
    'monthly' => ['Month', $reportLink('monthly', $reportType === 'daily' ? $ts : $targetTs)],
    'annual' => ['Year', $reportLink('annual', $ts)],
];

// Valid months per year, for the Month view's Month and Year selects.
$monthsByYear = [];
foreach ($range['months'] as $ym) {
    $monthsByYear[(int) substr($ym, 0, 4)][] = (int) substr($ym, 5, 2);
}
foreach ($monthsByYear as &$list) {
    sort($list);
}
unset($list);
$monthNames = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

// ---------- Display-only derived values ----------
$hasSales = !empty($categorySales) || !empty($dailyBreakdown)
    || ($reportType === 'annual' && array_sum(array_map('floatval', array_column($monthlyTotals ?? [], 'total'))) > 0);
$soldCount = count($productSales);
?>
<!DOCTYPE html>
<html>
<head>
    <?php $pageTitle = 'Sales Reports · ' . $typeLabel . ' · ' . $periodLabel; include __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="page-reports">
    <!-- Sidebar -->
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header report-header">
            <h1>
                Sales Reports
                <span class="report-header__sep" aria-hidden="true">·</span>
                <span class="report-header__type"><?= $esc($typeLabel) ?></span>
                <span class="report-header__sep" aria-hidden="true">·</span>
                <span class="report-header__period"><?= $esc($periodLabel) ?></span>
            </h1>
        </div>

        <?php if (!empty($errorMessage)): ?>
            <div role="alert" class="alert alert-warning">
                <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- Filter bar: view + period, step arrows, back to today, PDF -->
        <div class="filter-container report-filters">
            <form class="filter-form report-filters__form" method="GET" action="/reports" id="reportFilterForm">
                <div class="form-group">
                    <label for="reportView">View</label>
                    <select id="reportView">
                        <?php foreach ($viewLinks as $type => [$label, $href]): ?>
                            <option value="<?= $esc($type) ?>" data-href="<?= $esc($href) ?>" <?= $type === $reportType ? 'selected' : '' ?>><?= $esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <input type="hidden" name="report_type" value="<?= $esc($reportType) ?>">

                <?php if ($reportType == 'daily'): ?>
                    <div class="form-group">
                        <label for="reportDate">Date</label>
                        <input type="date" id="reportDate" name="date" value="<?= htmlspecialchars($selectedDate) ?>"
                               min="<?= $esc($range['firstDate']) ?>" max="<?= $esc($range['today']) ?>" onchange="this.form.submit()">
                    </div>
                <?php elseif ($reportType == 'monthly'): ?>
                    <div class="form-group">
                        <label for="reportMonth">Month</label>
                        <select id="reportMonth" name="month" onchange="this.form.submit()">
                            <?php foreach ($monthsByYear[(int) date('Y', $ts)] ?? [] as $m): ?>
                                <option value="<?= $esc(sprintf('%02d', $m)) ?>" <?= (int) date('n', $ts) === $m ? 'selected' : '' ?>><?= $esc($monthNames[$m]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="reportYear">Year</label>
                        <select id="reportYear" name="year" data-months="<?= $esc(json_encode($monthsByYear)) ?>">
                            <?php foreach (array_keys($monthsByYear) as $year): ?>
                                <option value="<?= $esc($year) ?>" <?= (int) date('Y', $ts) === $year ? 'selected' : '' ?>><?= $esc($year) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <div class="form-group">
                        <label for="reportAnnualYear">Year</label>
                        <select id="reportAnnualYear" name="date" onchange="this.form.submit()">
                            <?php foreach ($range['years'] as $year): ?>
                                <option value="<?= $esc($year) ?>" <?= (int) date('Y', $ts) === (int) $year ? 'selected' : '' ?>><?= $esc($year) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
            </form>

            <div class="report-nav" role="group" aria-label="Step through periods">
                <?php if ($hasPrev): ?>
                    <a class="icon-btn" id="prevLink" href="<?= $esc($reportLink($reportType, $prevTs)) ?>" aria-label="Previous <?= $esc($unitWord) ?>" title="Previous <?= $esc($unitWord) ?>">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M15 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                <?php else: ?>
                    <span class="icon-btn is-disabled" id="prevLink" aria-disabled="true" title="No earlier sales">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M15 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                <?php endif; ?>
                <span class="report-nav__label"><?= $esc($periodLabel) ?></span>
                <?php if ($hasNext): ?>
                    <a class="icon-btn" id="nextLink" href="<?= $esc($reportLink($reportType, $nextTs)) ?>" aria-label="Next <?= $esc($unitWord) ?>" title="Next <?= $esc($unitWord) ?>">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                <?php else: ?>
                    <span class="icon-btn is-disabled" id="nextLink" aria-disabled="true" title="No later <?= $esc($unitWord) ?> yet">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                <?php endif; ?>
            </div>

            <?php if (!$isCurrent): ?>
                <a class="view-btn view-btn--secondary" id="backToToday" href="<?= $esc($reportLink('daily', $todayTs)) ?>">Back to Today</a>
            <?php endif; ?>

            <div class="download-container">
                <form method="POST" action="/download-report">
                    <input type="hidden" name="report_type" value="<?= htmlspecialchars($reportType) ?>">
                    <input type="hidden" name="date" value="<?= htmlspecialchars($selectedDate) ?>">
                    <button type="submit" class="download-btn">
                        Download PDF Report
                    </button>
                </form>
            </div>
        </div>

        <!-- Key figures -->
        <div class="kpi-grid kpi-grid--3">
            <div class="kpi kpi--total">
                <div class="kpi-label">Total sales</div>
                <div class="kpi-value total-amount" id="kpiTotal">RM <?= number_format($totalSales, 2) ?></div>
            </div>
            <div class="kpi kpi--cash">
                <div class="kpi-label"><span class="badge badge-cash">Cash</span></div>
                <div class="kpi-value" id="kpiCash">RM <?= number_format($cashSales, 2) ?></div>
            </div>
            <div class="kpi kpi--qr">
                <div class="kpi-label"><span class="badge badge-qr">QR</span></div>
                <div class="kpi-value" id="kpiQr">RM <?= number_format($qrSales, 2) ?></div>
            </div>
        </div>

        <?php if (!$hasSales): ?>
            <!-- Empty period: a clear message instead of an empty chart and tables -->
            <div class="form-container empty-panel" role="status">
                <h2>No sales <?= $reportType === 'daily' ? 'on' : 'in' ?> <?= $esc($periodLabel) ?></h2>
                <p>There are no saved receipts for this <?= $esc($unitWord) ?>.</p>
            </div>
        <?php else: ?>
            <!-- Sales trend -->
            <div class="chart-card chart-card--trend" id="salesTrendCard">
                <h3>Sales Trend <span class="hint">(<?= $reportType === 'annual' ? 'by month' : ($reportType === 'monthly' ? 'by day' : 'by hour') ?>)</span></h3>
                <div class="chart-container chart-container--trend">
                    <canvas id="salesTrendChart" aria-label="Sales trend bar chart" role="img"></canvas>
                    <p class="chart-empty" hidden>No sales to chart for this period.</p>
                </div>
            </div>

            <!-- What was sold: same rows, order and numbers as the product breakdown, in a scrolling box -->
            <div class="form-container">
                <h2>What was sold</h2>
                <?php if ($soldCount > 8): ?>
                    <p class="hint sold-hint" id="soldHint"><?= number_format($soldCount) ?> items. Scroll inside the list to see them all.</p>
                <?php endif; ?>
                <div class="table-scroll sold-scroll<?= $soldCount > 8 ? ' sold-scroll--more' : '' ?>" tabindex="0" role="region" aria-label="What was sold">
                    <table class="product-list sold-table" id="soldTable">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="num">Qty</th>
                                <th class="num">Amount (RM)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($productSales as $product): ?>
                            <tr>
                                <td class="cell-wrap"><?= $esc($product['category']) ?> - <?= $esc($product['type']) ?></td>
                                <td class="num"><?= $esc($product['quantity']) ?></td>
                                <td class="num"><?= number_format($product['total_sales'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <tr class="daily-total breakdown-total">
                                <td><strong>Total</strong></td>
                                <td class="num"><strong><?= array_sum(array_column($productSales, 'quantity')) ?></strong></td>
                                <td class="num"><strong><?= number_format($totalSales, 2) ?></strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Category Sales Summary -->
            <div class="form-container">
                <h2>Category Sales Summary</h2>
                <table class="product-list report-table" id="categoryTable">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th class="num">Quantity</th>
                            <th class="num">Amount (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categorySales as $category): ?>
                        <tr>
                            <td class="cell-wrap"><?= htmlspecialchars($category['category']) ?></td>
                            <td class="num"><?= htmlspecialchars((string) ($category['total_quantity']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="num"><?= number_format($category['total_sales'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="daily-total">
                            <td><strong>Total</strong></td>
                            <td class="num"><strong><?= array_sum(array_column($categorySales, 'total_quantity')) ?></strong></td>
                            <td class="num"><strong><?= number_format($totalSales, 2) ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

    </div>
    <?php
    // ---------- Chart data (same values as before; zero-filled gaps for the bar chart) ----------
    $chartData = [
        'payment' => [
            'cash' => $cashSales ?? 0,
            'qr' => $qrSales ?? 0
        ],
        'trend' => [
            'labels' => [],
            'data' => [],
            'unit' => $reportType === 'annual' ? 'month' : ($reportType === 'monthly' ? 'day' : 'hour')
        ]
    ];

    if ($reportType == 'monthly' && !empty($dailyBreakdown)) {
        // Same daily sums as before; days without sales between the first and last sale day are 0.
        $byDay = [];
        foreach ($dailyBreakdown as $sale) {
            $d = date('Y-m-d', strtotime($sale['sale_date']));
            if (!isset($byDay[$d])) $byDay[$d] = 0;
            $byDay[$d] += $sale['total_amount'];
        }
        ksort($byDay);
        $first = strtotime(array_key_first($byDay));
        $last = strtotime(array_key_last($byDay));
        for ($t = $first; $t <= $last; $t = strtotime('+1 day', $t)) {
            $d = date('Y-m-d', $t);
            $chartData['trend']['labels'][] = date('d/m', $t);
            $chartData['trend']['data'][] = $byDay[$d] ?? 0;
        }
    } elseif ($reportType == 'annual' && !empty($monthlyTotals)) {
        foreach ($monthlyTotals as $month) {
            $chartData['trend']['labels'][] = $month['month'];
            $chartData['trend']['data'][] = $month['total'];
        }
    } elseif ($reportType == 'daily' && !empty($dailyBreakdown)) {
        // Same hourly sums as before; hours between the first and last sale hour with no sales are 0.
        $byHour = [];
        foreach ($dailyBreakdown as $sale) {
            $h = (int) date('G', strtotime($sale['created_at']));
            if (!isset($byHour[$h])) $byHour[$h] = 0;
            $byHour[$h] += $sale['total_amount'];
        }
        for ($h = min(array_keys($byHour)); $h <= max(array_keys($byHour)); $h++) {
            $chartData['trend']['labels'][] = date('h A', mktime($h, 0, 0, 1, 1, 2000));
            $chartData['trend']['data'][] = $byHour[$h] ?? 0;
        }
    }
    ?>
    <script>
        window.reportData = <?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="/js/chart-4.5.1.umd.min.js"></script>
    <script src="/js/reports.js"></script>
</body>
</html>
