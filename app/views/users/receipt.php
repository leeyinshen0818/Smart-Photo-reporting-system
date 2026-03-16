<!DOCTYPE html>
<html>

<head>
    <title>Receipt</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Receipt page uses its own styles for print-optimized layout */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Courier New', monospace;
            font-size: 14px;
            color: #333;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
            background-color: #f1f5f9;
            min-height: 100vh;
        }

        .receipt {
            background: #fff;
            width: 700px;
            max-width: 100%;
            padding: 40px 32px;
            border-radius: 10px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.08), 0 2px 4px -2px rgba(0, 0, 0, 0.04);
            line-height: 1.6;
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px dashed #000;
        }

        .shop-title {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
        }

        .receipt-header img {
            width: 40px;
            height: auto;
            margin-right: 10px;
        }

        .receipt-header h2 {
            margin: 0;
            font-size: 20px;
            font-weight: bold;
        }

        .receipt-header p {
            margin: 3px 0;
            font-size: 13px;
        }

        .order-id {
            font-size: 14px;
            margin-top: 10px;
            font-weight: bold;
        }

        .receipt-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 13px;
        }

        .receipt-table th {
            border-bottom: 1px dashed #000;
            padding: 6px 10px;
            text-align: left;
            white-space: nowrap;
        }

        .receipt-table td {
            padding: 6px 10px;
            text-align: left;
            vertical-align: top;
        }

        .category-col {
            width: 12%;
        }

        .type-col {
            width: 35%;
        }

        .qty-col {
            width: 8%;
            text-align: center;
        }

        .remarks-col {
            width: 30%;
        }

        .price-col {
            width: 15%;
            text-align: right;
        }

        .total {
            margin-top: 20px;
            padding: 15px 12px;
            border-top: 1px dashed #000;
            font-weight: bold;
            display: flex;
            justify-content: flex-end;
            font-size: 16px;
        }

        .total span {
            min-width: 150px;
            text-align: right;
        }

        .receipt-footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 15px;
            border-top: 1px dashed #000;
            font-size: 12px;
        }

        .receipt-footer p {
            margin: 3px 0;
        }

        .no-print {
            margin-top: 24px;
            display: flex;
            gap: 12px;
        }

        .btn {
            font-family: 'Inter', sans-serif;
            padding: 10px 24px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
            color: #fff;
        }

        .btn:first-child {
            background-color: #10b981;
        }

        .btn:first-child:hover {
            background-color: #059669;
        }

        .btn:last-child {
            background-color: #64748b;
        }

        .btn:last-child:hover {
            background-color: #475569;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        @media print {
            body {
                background: none;
                padding: 0;
            }

            .receipt {
                box-shadow: none;
                border-radius: 0;
                padding: 20px;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <div class="receipt">
        <div class="receipt-header">
            <div class="shop-title">
                <img src="/images/logo.png" alt="Smart Photo and Watches Logo">
                <h2>SMART PHOTO AND WATCHES</h2>
            </div>
            <p>198703050233 (JM0114142-V)</p>
            <p>51, Jalan Besar, 86200, Simpang Renggam, Johor</p>
            <p>Tel: 07-7550822 | WhatsApp: 0167350537</p>
            <p>Email: meimay0708@gmail.com</p>
            <p><?= date('d/m/Y H:i') ?></p>
            <p>Payment Method: <?= ucfirst(htmlspecialchars($payment_method)) ?></p>
            <div class="order-id">RECEIPT #<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?></div>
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
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td class="category-col"><?= strtoupper(htmlspecialchars($product['category'])) ?></td>
                        <td class="type-col">
                            <?= htmlspecialchars($product['type']) ?>
                            <?= !empty($product['sub_type']) ? ' (' . htmlspecialchars($product['sub_type']) . ')' : '' ?>
                        </td>
                        <td class="qty-col"><?= htmlspecialchars($product['quantity']) ?></td>
                        <td class="remarks-col"><?= htmlspecialchars($product['remarks'] ?: '-') ?></td>
                        <td class="price-col"><?= number_format($product['price'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="total">
            <span>TOTAL: RM <?= number_format($total_price, 2) ?></span>
        </div>

        <div class="receipt-footer">
            <p>Thank you for your business</p>
            <p>Please come again</p>
        </div>
    </div>

    <div class="no-print">
        <button class="btn" onclick="window.print()">Print</button>
        <button class="btn" onclick="window.location.href='/'">Back</button>
    </div>
</body>

</html>