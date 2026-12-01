<?php
/** @var array $order */
/** @var array $form */
/** @var array $errors */
/** @var array $products */

$e = function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

// Group existing products by category for the dropdowns.
$productsByCategory = [];
foreach ($products as $product) {
    $productsByCategory[$product['category']][] = $product;
}

$orderId = (int) $order['id'];
$receiptNo = receipt_no($orderId); // e.g. #022085 (display only)
?>
<!DOCTYPE html>
<html>

<head>
    <?php $pageTitle = 'Edit Receipt ' . $receiptNo; include __DIR__ . '/../partials/head.php'; ?>
</head>

<body>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <h1>Edit Receipt <?= $e($receiptNo) ?></h1>
        </div>

        <div class="form-container">
            <button type="button" class="back-btn"
                onclick="window.location.href='/view-order/<?= $orderId ?>'">Cancel</button>

            <div class="order-info">
                <div class="order-date">
                    Receipt <?= $e($receiptNo) ?> &middot;
                    Order Date: <?= $e(date('d/m/Y H:i', strtotime($order['created_at']))) ?>
                    (the receipt number and date will not change)
                </div>
            </div>

            <?php if (!empty($errors)): ?>
                <div role="alert" class="alert alert-error">
                    <strong>Not saved:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= $e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (empty($order['lines'])): ?>
                <div role="alert" class="alert alert-warning">
                    This order has no item lines, so there is nothing to edit here.
                    Saved total: RM <?= $e(number_format((float) $order['total_amount'], 2)) ?>,
                    payment: <?= $e(ucfirst((string) $order['payment_method'])) ?>.
                </div>
                <a class="view-btn"
                    href="/sales?date=<?= $e(date('Y-m-d', strtotime($order['created_at']))) ?>">Back to Sales History</a>
            <?php else: ?>
            <form method="POST" action="/update-order/<?= $orderId ?>" id="editOrderForm">
                <div class="form-group form-group--narrow">
                    <label for="payment_method">Payment Method</label>
                    <select name="payment_method" id="payment_method" required>
                        <option value="cash" <?= $form['payment_method'] === 'cash' ? 'selected' : '' ?>>Cash</option>
                        <option value="qr" <?= $form['payment_method'] === 'qr' ? 'selected' : '' ?>>QR</option>
                    </select>
                </div>

                <table class="product-list edit-table">
                    <thead>
                        <tr>
                            <th class="col-product">Product</th>
                            <th class="col-qty num">Quantity</th>
                            <th class="col-price num">Price (RM, line total)</th>
                            <th>Remarks</th>
                            <th class="col-remove">Remove</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order['lines'] as $line):
                            $rid = (int) $line['id'];
                            $f = $form['lines'][$rid] ?? [
                                'product_id' => '', 'quantity' => '', 'price' => '', 'remarks' => '', 'remove' => false
                            ];
                            $selectedId = (string) $f['product_id'];
                            $name = 'lines[' . $rid . ']';
                            ?>
                            <?php $lineNo = ($lineNo ?? 0) + 1; ?>
                            <tr class="edit-line<?= $f['remove'] ? ' is-removed' : '' ?>">
                                <td>
                                    <select class="edit-input" name="<?= $name ?>[product_id]" aria-label="Line <?= $lineNo ?> product">
                                        <option value="">-- choose a product --</option>
                                        <?php foreach ($productsByCategory as $category => $items): ?>
                                            <optgroup label="<?= $e($category) ?>">
                                                <?php foreach ($items as $p):
                                                    // "Category - Type - Sub-type", so e.g. Printing/Photostat "Color" are distinguishable.
                                                    $label = $p['category'] . ' - ' . $p['type']
                                                        . (!empty($p['sub_type']) ? ' - ' . $p['sub_type'] : '');
                                                    ?>
                                                    <option value="<?= (int) $p['id'] ?>"
                                                        <?= $selectedId === (string) (int) $p['id'] ? 'selected' : '' ?>>
                                                        <?= $e($label) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input class="edit-input num" type="number" name="<?= $name ?>[quantity]" min="1" step="1" aria-label="Line <?= $lineNo ?> quantity"
                                        value="<?= $e($f['quantity']) ?>">
                                </td>
                                <td>
                                    <input class="edit-input line-price num" type="number" name="<?= $name ?>[price]" min="0" aria-label="Line <?= $lineNo ?> price"
                                        max="99999999.99" step="0.01" value="<?= $e($f['price']) ?>">
                                </td>
                                <td>
                                    <?php /* The "\n" right after <textarea> is dropped by the HTML parser; it keeps a
                                       remark that starts with a line break intact. */ ?>
                                    <textarea class="edit-input edit-remarks" name="<?= $name ?>[remarks]" rows="2" maxlength="500"
                                        aria-label="Line <?= $lineNo ?> remarks"><?= "\n" . $e($f['remarks']) ?></textarea>
                                </td>
                                <td class="col-remove">
                                    <label class="remove-toggle">
                                        <input class="line-remove" type="checkbox" name="<?= $name ?>[remove]" value="1"
                                            <?= $f['remove'] ? 'checked' : '' ?>>
                                        <span>Remove<span class="visually-hidden"> line <?= $lineNo ?></span></span>
                                    </label>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td colspan="2" class="num"><strong>New total (preview):</strong></td>
                            <td class="num"><strong>RM <span id="previewTotal">0.00</span></strong></td>
                            <td colspan="2" class="hint">
                                Was RM <?= $e(number_format((float) $order['total_amount'], 2)) ?>.
                                The total is worked out again from the lines when you save.
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="action-buttons">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        (function () {
            var form = document.getElementById('editOrderForm');
            if (!form) { return; } // order without lines: no form on the page
            var totalEl = document.getElementById('previewTotal');
            var rows = Array.prototype.slice.call(document.querySelectorAll('tr.edit-line'));

            function refresh() {
                var total = 0;
                var kept = 0;
                rows.forEach(function (row) {
                    var removed = row.querySelector('.line-remove').checked;
                    row.style.opacity = removed ? '0.45' : '';
                    if (!removed) {
                        kept++;
                        var v = parseFloat(row.querySelector('.line-price').value);
                        if (!isNaN(v)) { total += v; }
                    }
                });
                // Display only; the server recalculates the real total.
                totalEl.textContent = total.toFixed(2);
                return kept;
            }

            form.addEventListener('input', refresh);
            form.addEventListener('change', refresh);
            form.addEventListener('submit', function (ev) {
                if (refresh() < 1) {
                    ev.preventDefault();
                    alert('At least one line must remain. To remove the whole order, use Delete on the Sales page.');
                    return;
                }
                if (!confirm('Save changes to receipt <?= $e($receiptNo) ?>?')) {
                    ev.preventDefault();
                }
            });
            refresh();
        })();
    </script>
</body>

</html>
