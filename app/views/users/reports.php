<!DOCTYPE html>
<html>
<head>
    <title>Sales Reports</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <!-- Sidebar -->
    <!-- Sidebar -->
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Sales Reports</h1>
        </div>

        <!-- Filter Section -->
        <div class="filter-container">
            <form class="filter-form" method="GET">
                <div class="form-group">
                    <label>Report Type</label>
                    <select name="report_type" onchange="this.form.submit()">
                        <option value="daily" <?= $reportType == 'daily' ? 'selected' : '' ?>>Daily Report</option>
                        <option value="monthly" <?= $reportType == 'monthly' ? 'selected' : '' ?>>Monthly Report</option>
                        <option value="annual" <?= $reportType == 'annual' ? 'selected' : '' ?>>Annual Report</option>
                    </select>
                </div>
                
                <?php if ($reportType == 'daily'): ?>
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" name="date" value="<?= htmlspecialchars($selectedDate) ?>" onchange="this.form.submit()">
                    </div>
                <?php elseif ($reportType == 'monthly'): ?>
                    <div class="form-group">
                        <label>Year</label>
                        <select name="year" onchange="this.form.submit()">
                            <?php 
                            $currentYear = date('Y');
                            $selectedYear = date('Y', strtotime($selectedDate));
                            for ($year = $currentYear; $year >= $currentYear - 5; $year--): 
                            ?>
                                <option value="<?= $year ?>" <?= $selectedYear == $year ? 'selected' : '' ?>>
                                    <?= $year ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Month</label>
                        <select name="month" onchange="this.form.submit()">
                            <?php 
                            $months = [
                                '01' => 'January', '02' => 'February', '03' => 'March',
                                '04' => 'April', '05' => 'May', '06' => 'June',
                                '07' => 'July', '08' => 'August', '09' => 'September',
                                '10' => 'October', '11' => 'November', '12' => 'December'
                            ];
                            $selectedMonth = date('m', strtotime($selectedDate));
                            foreach ($months as $value => $label): 
                            ?>
                                <option value="<?= $value ?>" <?= $selectedMonth == $value ? 'selected' : '' ?>>
                                    <?= $label ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <div class="form-group">
                        <label>Year</label>
                        <select name="date" onchange="this.form.submit()">
                            <?php 
                            $currentYear = date('Y');
                            for ($year = $currentYear; $year >= $currentYear - 5; $year--): 
                            ?>
                                <option value="<?= $year ?>-01-01" <?= date('Y', strtotime($selectedDate)) == $year ? 'selected' : '' ?>>
                                    <?= $year ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <!-- Move download button to bottom -->
        <div class="download-container">
            <form method="POST" action="/download-report">
                <input type="hidden" name="report_type" value="<?= htmlspecialchars($reportType) ?>">
                <input type="hidden" name="date" value="<?= htmlspecialchars($selectedDate) ?>">
                <button type="submit" class="download-btn">
                    Download PDF Report
                </button>
            </form>
        </div>

        <!-- Total Sales -->
        <div class="total-sales">
            <div class="total-label">Total Sales Amount</div>
            <div class="total-amount">RM <?= number_format($totalSales, 2) ?></div>
            <div class="payment-breakdown">
                <div class="payment-method-sales">
                    <span class="payment-label">Cash:</span>
                    <span class="payment-amount">RM <?= number_format($cashSales, 2) ?></span>
                    <span class="payment-percentage">(<?= $totalSales > 0 ? number_format(($cashSales / $totalSales) * 100, 1) : '0' ?>%)</span>
                </div>
                <div class="payment-method-sales">
                    <span class="payment-label">QR:</span>
                    <span class="payment-amount">RM <?= number_format($qrSales, 2) ?></span>
                    <span class="payment-percentage">(<?= $totalSales > 0 ? number_format(($qrSales / $totalSales) * 100, 1) : '0' ?>%)</span>
                </div>
            </div>
        </div>

        <!-- Charts Dashboard -->
        <div class="charts-grid">
            <div class="chart-card" id="salesTrendCard">
                <h3>Sales Trend</h3>
                <div class="chart-container">
                    <canvas id="salesTrendChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="charts-row">
            <div class="chart-card" id="categoryCard">
                <h3>Category Distribution</h3>
                <div class="chart-container">
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
            <div class="chart-card" id="paymentCard">
                <h3>Payment Methods</h3>
                <div class="chart-container">
                    <canvas id="paymentChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Daily Sales Breakdown for Daily Reports -->
        <?php if ($reportType == 'daily'): ?>
            <div class="form-container">
                <div class="section-header" onclick="toggleDailyBreakdown()">
                    <h2>Daily Sales Breakdown <span id="toggleIcon">▶</span></h2>
                </div>
                
                <div id="dailyBreakdownContent" style="display: none;">
                    <table class="product-list" style="margin-bottom: 20px;">
                        <thead>
                            <tr>
                                <th style="width: 20%;">Time</th>
                                <th style="width: 55%;">Receipt ID</th>
                                <th style="width: 25%; text-align: right;">Amount (RM)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if (!empty($dailyBreakdown)):
                                $totalAmount = 0;
                                foreach ($dailyBreakdown as $sale): 
                                    $totalAmount += $sale['total_amount'];
                            ?>
                                <tr>
                                    <td><?= date('h:i A', strtotime($sale['created_at'])) ?></td>
                                    <td>
                                        <?= $sale['receipt_id'] ?>
                                        <?php if (!empty($sale['product_types'])): ?>
                                            <span style="color: var(--color-text-muted); font-size: 0.9em;">(<?= $sale['product_types'] ?>)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: right;"><?= number_format($sale['total_amount'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                                <tr class="daily-total">
                                    <td colspan="2" style="text-align: right;">
                                        <strong>Daily Total</strong>
                                    </td>
                                    <td style="text-align: right;">
                                        <strong><?= number_format($totalAmount, 2) ?></strong>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="empty-state">No sales data available for this day</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!empty($dailyBreakdown)): ?>
                <script>
                function toggleDailyBreakdown() {
                    const content = document.getElementById('dailyBreakdownContent');
                    const icon = document.getElementById('toggleIcon');
                    
                    if (content.style.display === 'none') {
                        content.style.display = 'block';
                        icon.textContent = '▼';
                    } else {
                        content.style.display = 'none';
                        icon.textContent = '▶';
                    }
                }
                </script>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Daily Breakdown for Monthly Reports -->
        <?php if ($reportType == 'monthly'): ?>
            <div class="form-container">
                <div class="section-header" onclick="toggleDailyBreakdown()">
                    <h2>Daily Sales Breakdown <span id="toggleIcon">▶</span></h2>
                </div>
                
                <div id="dailyBreakdownContent" style="display: none;">
                    <!-- Add date filter -->
                    <div class="filter-form" style="margin-bottom: 15px;">
                        <div class="form-group" style="max-width: 200px;">
                            <select id="dayFilter" onchange="filterDailySales(this.value)" <?= empty($dailyBreakdown) ? 'disabled' : '' ?>>
                                <option value="all">All Days</option>
                                <?php 
                                $salesDates = [];
                                foreach ($dailyBreakdown as $sale) {
                                    $date = date('Y-m-d', strtotime($sale['sale_date']));
                                    $salesDates[$date] = date('d/m/Y', strtotime($sale['sale_date']));
                                }
                                ksort($salesDates);
                                foreach ($salesDates as $date => $formattedDate) {
                                    echo "<option value=\"{$date}\">{$formattedDate}</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <!-- Add this JavaScript function -->
                    <script>
                    function filterDailySales(selectedDate) {
                        const rows = document.querySelectorAll('.sale-row, .daily-subtotal');
                        let currentDate = '';
                        let dailyTotal = 0;
                        let filteredTotal = 0;  // Track total for filtered rows
                        let lastSubtotalRow = null;

                        rows.forEach(row => {
                            if (selectedDate === 'all' || row.dataset.date === selectedDate) {
                                row.style.display = '';
                                
                                if (row.classList.contains('sale-row')) {
                                    const amount = parseFloat(row.querySelector('td:last-child').textContent.replace(',', ''));
                                    filteredTotal += amount;  // Add to filtered total
                                    
                                    if (currentDate !== row.dataset.date) {
                                        if (lastSubtotalRow) {
                                            lastSubtotalRow.querySelector('td:last-child').textContent = 
                                                dailyTotal.toFixed(2);
                                        }
                                        currentDate = row.dataset.date;
                                        dailyTotal = amount;
                                    } else {
                                        dailyTotal += amount;
                                    }
                                } else if (row.classList.contains('daily-subtotal')) {
                                    lastSubtotalRow = row;
                                }
                            } else {
                                row.style.display = 'none';
                            }
                        });

                        // Update the last day's total
                        if (lastSubtotalRow) {
                            lastSubtotalRow.querySelector('td:last-child').textContent = 
                                dailyTotal.toFixed(2);
                        }

                        // Update the monthly/filtered total row
                        const monthlyTotalRow = document.querySelector('.daily-total');
                        if (monthlyTotalRow) {
                            const totalLabel = monthlyTotalRow.querySelector('td:first-child');
                            const totalAmount = monthlyTotalRow.querySelector('td:last-child');
                            
                            if (selectedDate === 'all') {
                                totalLabel.innerHTML = '<strong>Monthly Total</strong>';
                                // Use the original monthly total
                                totalAmount.innerHTML = '<strong>' + totalAmount.getAttribute('data-original-total') + '</strong>';
                            } else {
                                totalLabel.innerHTML = '<strong>Daily Total</strong>';
                                totalAmount.innerHTML = '<strong>' + filteredTotal.toFixed(2) + '</strong>';
                            }
                        }
                    }

                    // Store the original monthly total when the page loads
                    document.addEventListener('DOMContentLoaded', function() {
                        const monthlyTotalCell = document.querySelector('.daily-total td:last-child');
                        if (monthlyTotalCell) {
                            monthlyTotalCell.setAttribute('data-original-total', monthlyTotalCell.textContent.trim());
                        }
                    });
                    </script>

                    <!-- Sales table -->
                    <table class="product-list" style="margin-bottom: 20px;">
                        <thead>
                            <tr>
                                <th style="width: 25%;">Date</th>
                                <th style="width: 55%;">Receipt ID</th>
                                <th style="width: 20%; text-align: right;">Amount (RM)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if (!empty($dailyBreakdown)):
                                $totalAmount = 0;
                                $currentDate = '';
                                $dailyTotal = 0;
                                
                                foreach ($dailyBreakdown as $index => $sale): 
                                    $saleDate = $sale['sale_date'];
                                    $totalAmount += $sale['total_amount'];
                                    
                                    // If date changed or first item
                                    if ($currentDate !== $saleDate):
                                        // Show previous day's total if not first item
                                        if ($currentDate !== '' && $dailyTotal > 0):
                                        ?>
                                            <tr class="daily-subtotal" style="background-color: var(--color-bg);">
                                                <td colspan="2" style="text-align: right; border-top: 1px solid var(--color-border);">
                                                    <strong>Total for <?= date('d/m/Y', strtotime($currentDate)) ?></strong>
                                                </td>
                                                <td style="text-align: right; border-top: 1px solid var(--color-border);">
                                                    <strong><?= number_format($dailyTotal, 2) ?></strong>
                                                </td>
                                            </tr>
                                        <?php 
                                        endif;
                                        
                                        $currentDate = $saleDate;
                                        $dailyTotal = 0;
                                    endif;
                                    
                                    $dailyTotal += $sale['total_amount'];
                                    ?>
                                    <tr class="sale-row" data-date="<?= $sale['sale_date'] ?>">
                                        <td><?= date('d/m/Y', strtotime($sale['sale_date'])) ?></td>
                                        <td>
                                            <?= $sale['receipt_id'] ?>
                                            <?php if (!empty($sale['product_types'])): ?>
                                                <span style="color: var(--color-text-muted); font-size: 0.9em;">(<?= $sale['product_types'] ?>)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: right;"><?= number_format($sale['total_amount'], 2) ?></td>
                                    </tr>
                                    <?php
                                    // Show last day's total
                                    if ($index === count($dailyBreakdown) - 1 && $dailyTotal > 0):
                                    ?>
                                        <tr class="daily-subtotal" style="background-color: var(--color-bg);">
                                            <td colspan="2" style="text-align: right; border-top: 1px solid var(--color-border);">
                                                <strong>Total for <?= date('d/m/Y', strtotime($saleDate)) ?></strong>
                                            </td>
                                            <td style="text-align: right; border-top: 1px solid var(--color-border);">
                                                <strong><?= number_format($dailyTotal, 2) ?></strong>
                                            </td>
                                        </tr>
                                    <?php
                                    endif;
                                endforeach;
                                ?>
                                <tr class="daily-total">
                                    <td colspan="2" style="text-align: right;">
                                        <strong>Monthly Total</strong>
                                    </td>
                                    <td style="text-align: right;">
                                        <strong><?= number_format($totalAmount, 2) ?></strong>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="empty-state">No sales data available for this month</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>
        <?php endif; ?>
        
        <!-- Monthly Sales Breakdown for Annual Reports -->
        <?php if ($reportType == 'annual'): ?>
            <div class="form-container">
                <h2>Monthly Sales Breakdown</h2>
                <table class="product-list">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Total Sales (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $annualTotal = 0;
                        foreach ($monthlyTotals as $monthly): 
                            $annualTotal += $monthly['total'];
                        ?>
                            <tr>
                                <td><?= $monthly['month'] ?></td>
                                <td><?= number_format($monthly['total'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        
                        <tr class="daily-total">
                            <td><strong>Total</strong></td>
                            <td><strong><?= number_format($annualTotal, 2) ?></strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Category Sales Summary -->
        <div class="form-container">
            <h2>Category Sales Summary</h2>
            <table class="product-list">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>No. Order</th>
                        <th>Total Quantity</th>
                        <th>Total Sales (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categorySales as $category): ?>
                    <tr>
                        <td><?= htmlspecialchars($category['category']) ?></td>
                        <td><?= $category['order_count'] ?></td>
                        <td><?= $category['total_quantity'] ?></td>
                        <td><?= number_format($category['total_sales'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="daily-total">
                        <td><strong>Total</strong></td>
                        <td><strong><?= array_sum(array_column($categorySales, 'order_count')) ?></strong></td>
                        <td><strong><?= array_sum(array_column($categorySales, 'total_quantity')) ?></strong></td>
                        <td><strong><?= number_format($totalSales, 2) ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Product Sales Breakdown -->
        <div class="form-container">
            <h2>Product Sales Breakdown</h2>
            <table class="product-list">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Type</th>
                        <th>No. Order</th>
                        <th>Quantity Sold</th>
                        <th>Total Sales (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productSales as $product): ?>
                    <tr>
                        <td><?= htmlspecialchars($product['category']) ?></td>
                        <td><?= htmlspecialchars($product['type']) ?></td>
                        <td><?= $product['type_count'] ?></td>
                        <td><?= $product['quantity'] ?></td>
                        <td><?= number_format($product['total_sales'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="daily-total">
                        <td><strong>Total</strong></td>
                        <td></td>
                        <td><strong><?= array_sum(array_column($productSales, 'type_count')) ?></strong></td>
                        <td><strong><?= array_sum(array_column($productSales, 'quantity')) ?></strong></td>
                        <td><strong><?= number_format($totalSales, 2) ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>
    <?php
    // Prepare Chart Data
    $chartData = [
        'payment' => [
            'cash' => $cashSales ?? 0,
            'qr' => $qrSales ?? 0
        ],
        'categories' => [
            'labels' => [],
            'data' => []
        ],
        'trend' => [
            'labels' => [],
            'data' => []
        ]
    ];

    if (!empty($categorySales)) {
        foreach ($categorySales as $cat) {
            $chartData['categories']['labels'][] = $cat['category'];
            $chartData['categories']['data'][] = $cat['total_sales'];
        }
    }

    if ($reportType == 'monthly' && !empty($dailyBreakdown)) {
        $dailyTotals = [];
        foreach ($dailyBreakdown as $sale) {
            $date = date('d/m', strtotime($sale['sale_date']));
            if (!isset($dailyTotals[$date])) $dailyTotals[$date] = 0;
            $dailyTotals[$date] += $sale['total_amount'];
        }
        $chartData['trend']['labels'] = array_keys($dailyTotals);
        $chartData['trend']['data'] = array_values($dailyTotals);
    } elseif ($reportType == 'annual' && !empty($monthlyTotals)) {
        foreach ($monthlyTotals as $month) {
            $chartData['trend']['labels'][] = $month['month'];
            $chartData['trend']['data'][] = $month['total'];
        }
    } elseif ($reportType == 'daily' && !empty($dailyBreakdown)) {
        $hourlyTotals = [];
        foreach ($dailyBreakdown as $sale) {
            $hour = date('h A', strtotime($sale['created_at']));
            if (!isset($hourlyTotals[$hour])) $hourlyTotals[$hour] = 0;
            $hourlyTotals[$hour] += $sale['total_amount'];
        }
        $chartData['trend']['labels'] = array_keys($hourlyTotals);
        $chartData['trend']['data'] = array_values($hourlyTotals);
    }
    ?>
    <script>
        window.reportData = <?= json_encode($chartData) ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="/js/reports.js"></script>
</body>
</html>
