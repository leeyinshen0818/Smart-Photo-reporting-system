<!DOCTYPE html>
<html>

<head>
    <?php $pageTitle = 'Order Details'; include __DIR__ . '/../partials/head.php'; ?>
</head>

<body>
    <?php
    /** @var array $order */
    /** @var array $orderDetails */
    $hasLines = !empty($orderDetails);
    $orderId = (int) $order['id'];
    // As before: the first line's time; the order's own time when it has no lines.
    $displayDate = $hasLines ? $orderDetails[0]['created_at'] : $order['created_at'];
    ?>
    <!-- Sidebar -->
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Order Details · Receipt <?= e(receipt_no($orderId)) ?></h1>
        </div>

        <div class="form-container">
            <button class="back-btn"
                onclick="window.location.href='/sales?date=<?= date('Y-m-d', strtotime($displayDate)) ?>'">Back</button>

            <div class="order-info">
                <div class="order-date">
                    Order Date: <?= date('d/m/Y H:i', strtotime($displayDate)) ?>
                </div>
                <div class="payment-method">
                    Payment Method:
                    <?php $method = strtolower((string) ($order['payment_method'] ?? 'cash')); ?>
                    <span class="badge <?= $method === 'qr' ? 'badge-qr' : 'badge-cash' ?>"><?= $method === 'qr' ? 'QR' : 'Cash' ?></span>
                </div>
            </div>

            <?php if (!$hasLines): ?>
                <div role="alert" class="alert alert-warning">
                    This order has no item lines. Saved total: RM <?= number_format((float) $order['total_amount'], 2) ?>.
                </div>
            <?php else: ?>
            <table class="product-list">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Type</th>
                        <th class="num">Quantity</th>
                        <th>Remarks</th>
                        <th class="num">Price (RM)</th>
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
                            <td class="num"><?= htmlspecialchars($item['quantity']) ?></td>
                            <td class="cell-wrap cell-remarks"><?= !empty($item['remarks']) ? htmlspecialchars($item['remarks']) : '-' ?></td>
                            <td class="num"><?= number_format($item['price'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td colspan="4" class="num"><strong>Total:</strong></td>
                        <td class="num"><strong>RM <?= number_format($totalAmount, 2) ?></strong></td>
                    </tr>
                </tbody>
            </table>

            <div class="action-buttons">
                <a href="/edit-order/<?= $orderId ?>" class="view-btn view-btn--secondary">Edit</a>
                <button class="print-btn" onclick="showReceiptModal()">View Receipt</button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($hasLines): ?>
    <!-- Receipt Modal -->
    <div id="receiptModal" class="modal receipt-modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeReceiptModal()">&times;</span>
            <div class="receipt-header">
                <div class="shop-title">
                    <img src="/Images/logo.png" alt="Smart Photo and Watches Logo">
                    <h2>SMART PHOTO AND WATCHES</h2>
                </div>
                <p>198703050233 (JM0114142-V)</p>
                <p>51, Jalan Besar, 86200, Simpang Renggam, Johor</p>
                <p>Tel: 07-7550822 | WhatsApp: 0167350537</p>
                <p>Email: meimay0708@gmail.com</p>
                <p><?= date('d/m/Y H:i', strtotime($displayDate)) ?></p>
                <div class="order-id">RECEIPT #<?= str_pad((string) $orderId, 6, '0', STR_PAD_LEFT) ?></div>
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
    <?php endif; ?>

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

        // Close modal if clicking outside of it
        window.onclick = function (event) {
            const modal = document.getElementById('receiptModal');
            if (modal && event.target == modal) {
                closeReceiptModal();
            }
        }
    </script>
</body>

</html>