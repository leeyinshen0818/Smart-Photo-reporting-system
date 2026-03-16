<!DOCTYPE html>
<html>

<head>
    <title>Sales History</title>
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
            <h1>Sales History</h1>
        </div>

        <!-- Sales Statistics -->
        <div class="stats-container">
            <div class="stat-card">
                <h3>Today's Sales</h3>
                <div class="amount">RM <?= number_format($dailySales[0]['daily_total'] ?? 0, 2) ?></div>
                <div class="payment-breakdown">
                    <div class="payment-method">
                        <span>Cash:</span>
                        <span>RM <?= number_format($dailySales[0]['cash_total'] ?? 0, 2) ?></span>
                    </div>
                    <div class="payment-method">
                        <span>QR:</span>
                        <span>RM <?= number_format($dailySales[0]['qr_total'] ?? 0, 2) ?></span>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <h3>Monthly Sales</h3>
                <div class="amount">RM <?= number_format($monthlyTotal ?? 0, 2) ?></div>
                <div class="payment-breakdown">
                    <div class="payment-method">
                        <span>Cash:</span>
                        <span>RM <?= number_format($monthlyCashTotal ?? 0, 2) ?></span>
                    </div>
                    <div class="payment-method">
                        <span>QR:</span>
                        <span>RM <?= number_format($monthlyQrTotal ?? 0, 2) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Date Filter -->
        <div class="filter-container">
            <form class="filter-form" method="GET" action="/sales">
                <div class="form-group">
                    <label>Select Date:</label>
                    <input type="date" name="date" value="<?= htmlspecialchars($selectedDate) ?>"
                        onchange="this.form.submit()">
                </div>
            </form>
        </div>

        <!-- Orders Table -->
        <div class="form-container">
            <table class="product-list">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Items</th>
                        <th>Total Amount</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($orders)): ?>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?= htmlspecialchars($order['id']) ?></td>
                                <td><?= htmlspecialchars($order['formatted_date']) ?></td>
                                <td><?= htmlspecialchars($order['item_count']) ?> items</td>
                                <td>RM <?= number_format($order['total_amount'], 2) ?></td>
                                <td>
                                    <a href="/view-order/<?= $order['id'] ?>" class="view-btn">View Details</a>
                                    <button onclick="removeOrder(<?= $order['id'] ?>)" class="delete-btn">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-state">No orders found for this date.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function removeOrder(id) {
            if (confirm('Are you sure you want to delete this order? This action cannot be undone.')) {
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