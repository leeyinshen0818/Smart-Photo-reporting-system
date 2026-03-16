<!DOCTYPE html>
<html>

<head>
    <title>Order Details</title>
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
            <h1>Order Details #<?= $orderDetails[0]['order_id'] ?? '' ?></h1>
        </div>

        <div class="form-container">
            <button class="back-btn"
                onclick="window.location.href='/sales?date=<?= date('Y-m-d', strtotime($orderDetails[0]['created_at'])) ?>'">Back</button>

            <div class="order-info">
                <div class="order-date">
                    Order Date: <?= date('d/m/Y H:i', strtotime($orderDetails[0]['created_at'])) ?>
                </div>
                <div class="payment-method">
                    Payment Method: <?= ucfirst(htmlspecialchars($orderDetails[0]['payment_method'] ?? 'cash')) ?>
                </div>
            </div>

            <table class="product-list">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>Remarks</th>
                        <th>Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $totalAmount = 0;
                    foreach ($orderDetails as $item):
                        $totalAmount += $item['price'];
                        ?>
                        <tr>
                            <td><?= ucfirst(htmlspecialchars($item['category'])) ?></td>
                            <td>
                                <?= htmlspecialchars($item['type']) ?>
                                <?= !empty($item['sub_type']) ? ' (' . htmlspecialchars($item['sub_type']) . ')' : '' ?>
                            </td>
                            <td><?= htmlspecialchars($item['quantity']) ?></td>
                            <td><?= !empty($item['remarks']) ? htmlspecialchars($item['remarks']) : '-' ?></td>
                            <td>RM <?= number_format($item['price'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td colspan="4" style="text-align: right"><strong>Total:</strong></td>
                        <td><strong>RM <?= number_format($totalAmount, 2) ?></strong></td>
                    </tr>
                </tbody>
            </table>

            <div class="action-buttons">
                <button class="print-btn" onclick="showReceiptModal()">View Receipt</button>
            </div>
        </div>
    </div>

    <!-- Receipt Modal -->
    <div id="receiptModal" class="modal receipt-modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeReceiptModal()">&times;</span>
            <div class="receipt-header">
                <div class="shop-title">
                    <img src="/images/logo.png" alt="Smart Photo and Watches Logo">
                    <h2>SMART PHOTO AND WATCHES</h2>
                </div>
                <p>198703050233 (JM0114142-V)</p>
                <p>51, Jalan Besar, 86200, Simpang Renggam, Johor</p>
                <p>Tel: 07-7550822 | WhatsApp: 0167350537</p>
                <p>Email: meimay0708@gmail.com</p>
                <p><?= date('d/m/Y H:i', strtotime($orderDetails[0]['created_at'])) ?></p>
                <div class="order-id">RECEIPT #<?= str_pad($orderDetails[0]['order_id'], 6, '0', STR_PAD_LEFT) ?></div>
            </div>

            <table class="receipt-table">
                <thead>
                    <tr>
                        <th class="category-col">Category</th>
                        <th class="type-col">Type</th>
                        <th class="qty-col">Qty</th>
                        <th class="remarks-col">Remarks</th>
                        <th class="price-col">Price (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $totalAmount = 0;
                    foreach ($orderDetails as $item):
                        $totalAmount += $item['price'];
                        ?>
                        <tr>
                            <td class="category-col"><?= strtoupper(htmlspecialchars($item['category'])) ?></td>
                            <td class="type-col">
                                <?= htmlspecialchars($item['type']) ?>
                                <?= !empty($item['sub_type']) ? ' (' . htmlspecialchars($item['sub_type']) . ')' : '' ?>
                            </td>
                            <td class="qty-col"><?= htmlspecialchars($item['quantity']) ?></td>
                            <td class="remarks-col">
                                <?= !empty($item['remarks']) ? htmlspecialchars($item['remarks']) : '-' ?>
                            </td>
                            <td class="price-col"><?= number_format($item['price'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="receipt-total">
                <span>TOTAL: RM <?= number_format($totalAmount, 2) ?></span>
            </div>

            <div class="receipt-footer">
                <p>Thank you for your business</p>
                <p>Please come again</p>
            </div>

            <div class="receipt-actions">
                <button class="print-receipt-btn" onclick="printReceipt()">Print Receipt</button>
            </div>
        </div>
    </div>

    <script>
        function showReceiptModal() {
            document.getElementById('receiptModal').style.display = 'flex';
        }

        function closeReceiptModal() {
            document.getElementById('receiptModal').style.display = 'none';
        }

        function printReceipt() {
            window.print();
        }

        function downloadReceipt() {
            // Redirect to download endpoint with order ID
            window.location.href = '/download-receipt/<?= $orderDetails[0]['order_id'] ?>';
        }

        // Close modal if clicking outside of it
        window.onclick = function (event) {
            const modal = document.getElementById('receiptModal');
            if (event.target == modal) {
                closeReceiptModal();
            }
        }
    </script>
</body>

</html>