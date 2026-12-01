<?php
// Display-only labels. The figures come from the controller unchanged:
// - $dailySales: totals for $selectedDate
// - $monthlyTotal / $monthlyCashTotal / $monthlyQrTotal: the current calendar month (controller uses today's date)
$selectedTs = strtotime($selectedDate) ?: time();
$isToday = date('Y-m-d', $selectedTs) === date('Y-m-d');
$dayLabel = ($isToday ? "Today's sales · " : 'Sales on ') . date('j M Y', $selectedTs);
$monthLabel = 'This month · ' . date('F Y') . ' (to date)';
?>
<!DOCTYPE html>
<html>

<head>
    <?php $pageTitle = 'Sales History'; include __DIR__ . '/../partials/head.php'; ?>
</head>

<body>
    <!-- Sidebar -->
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Sales History</h1>
        </div>

        <!-- Sales Statistics -->
        <div class="stats-container">
            <div class="stat-card">
                <h3><?= e($dayLabel) ?></h3>
                <div class="amount">RM <?= number_format($dailySales[0]['daily_total'] ?? 0, 2) ?></div>
                <div class="payment-breakdown">
                    <div class="payment-method">
                        <span><span class="badge badge-cash">Cash</span></span>
                        <span class="num">RM <?= number_format($dailySales[0]['cash_total'] ?? 0, 2) ?></span>
                    </div>
                    <div class="payment-method">
                        <span><span class="badge badge-qr">QR</span></span>
                        <span class="num">RM <?= number_format($dailySales[0]['qr_total'] ?? 0, 2) ?></span>
                    </div>
                </div>
            </div>
            <div class="stat-card stat-card--month">
                <h3><?= e($monthLabel) ?></h3>
                <div class="amount">RM <?= number_format($monthlyTotal ?? 0, 2) ?></div>
                <div class="payment-breakdown">
                    <div class="payment-method">
                        <span><span class="badge badge-cash">Cash</span></span>
                        <span class="num">RM <?= number_format($monthlyCashTotal ?? 0, 2) ?></span>
                    </div>
                    <div class="payment-method">
                        <span><span class="badge badge-qr">QR</span></span>
                        <span class="num">RM <?= number_format($monthlyQrTotal ?? 0, 2) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Date Filter -->
        <div class="filter-container">
            <form class="filter-form" method="GET" action="/sales">
                <div class="form-group form-group--date">
                    <label for="salesDate">Show sales for</label>
                    <input type="date" id="salesDate" name="date" value="<?= htmlspecialchars($selectedDate) ?>"
                        onchange="this.form.submit()">
                </div>
            </form>
        </div>

        <!-- Orders Table -->
        <div class="form-container">
            <table class="product-list sales-table">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Date</th>
                        <th class="num">Items</th>
                        <th>Payment</th>
                        <th class="num">Total (RM)</th>
                        <th class="col-actions">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($orders)): ?>
                        <?php foreach ($orders as $order):
                            $method = strtolower((string) $order['payment_method']);
                            $itemCount = (int) $order['item_count']; ?>
                            <tr>
                                <td class="receipt-no"><?= e(receipt_no($order['id'])) ?></td>
                                <td><?= htmlspecialchars($order['formatted_date']) ?></td>
                                <td class="num"><?= $itemCount ?> <?= $itemCount === 1 ? 'item' : 'items' ?></td>
                                <td>
                                    <span class="badge <?= $method === 'qr' ? 'badge-qr' : 'badge-cash' ?>"><?= $method === 'qr' ? 'QR' : 'Cash' ?></span>
                                </td>
                                <td class="num"><?= number_format($order['total_amount'], 2) ?></td>
                                <td class="col-actions">
                                    <div class="row-actions">
                                        <a href="/view-order/<?= $order['id'] ?>" class="view-btn">View Details</a>
                                        <a href="/edit-order/<?= (int) $order['id'] ?>" class="view-btn view-btn--secondary">Edit</a>
                                        <button type="button" onclick="removeOrder(<?= $order['id'] ?>)" class="delete-btn">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-state">No sales on <?= e(date('j M Y', $selectedTs)) ?>. Pick another date above.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function removeOrder(id) {
            const receiptNo = '#' + String(id).padStart(6, '0');
            if (confirm('Delete receipt ' + receiptNo + '? This action cannot be undone, and the receipt number will not be reused.')) {
                fetch(`/remove-order/${id}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    }
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert(data.message || 'Failed to delete order');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to delete order');
                    });
            }
        }
    </script>
</body>

</html>
