<!DOCTYPE html>
<html>

<head>
    <title>Smart Photo and Watches</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/style.css">
</head>

<body>
    <!-- Sidebar -->
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Receipt Generator</h1>
        </div>

        <div class="form-container-split">
            <!-- Left Section: Add Product Form -->
            <div class="product-form-section">
                <div class="section-title">Add Product</div>

                <!-- Quick Add Buttons -->
                <div class="quick-add-section">
                    <div class="quick-add-header">
                        <label class="quick-add-label">Quick Add</label>
                        <button type="button" onclick="document.getElementById('quickAddModal').style.display='flex'"
                            class="quick-add-manage-btn" title="Manage Quick Add">⚙</button>
                    </div>
                    <div class="quick-add-buttons" id="quickAddButtons">
                        <?php if (!empty($quickProducts)): ?>
                            <?php foreach ($quickProducts as $qp): ?>
                                <button type="button"
                                    onclick="quickAdd('<?= htmlspecialchars($qp['category']) ?>','<?= htmlspecialchars($qp['type']) ?>','<?= htmlspecialchars($qp['subtype']) ?>',<?= $qp['quantity'] ?>,<?= $qp['price'] ?>)"
                                    class="quick-add-btn"><?= htmlspecialchars($qp['label']) ?></button>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="quick-add-empty">No quick products yet. Click ⚙ to add.</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="productForm">
                    <div class="form-group">
                        <label>Category:</label>
                        <select name="category" id="category" required>
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= htmlspecialchars($category['name']) ?>">
                                    <?= htmlspecialchars($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Type:</label>
                        <select name="type" id="typeSelect" required>
                            <option value="">Select type</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Sub Type:</label>
                        <select name="sub_type" id="subtypeSelect">
                            <option value="">Select sub type</option>
                        </select>
                    </div>

                    <!-- Only keep the mix printing options -->
                    <div id="mixPrintingOptions" class="sub-options hidden">
                        <div class="form-group">
                            <label>Black & White Quantity:</label>
                            <input type="number" name="bw_quantity" id="bwQuantity" min="0">
                        </div>
                        <div class="form-group">
                            <label>Color Quantity:</label>
                            <input type="number" name="color_quantity" id="colorQuantity" min="0">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Quantity:</label>
                        <input type="number" id="quantity" name="quantity" min="1" required>
                    </div>

                    <div class="form-group">
                        <label>Price:</label>
                        <input type="number" id="price" name="price" step="0.01" required>
                    </div>

                    <div class="form-group">
                        <label>Remarks:</label>
                        <textarea id="remarks" name="remarks"></textarea>
                    </div>

                    <button type="button" class="add-product" onclick="addProduct()">Add Product</button>
                </div>
            </div>

            <!-- Right Section: Product List -->
            <div class="product-list-section">
                <div class="section-title">Product List</div>
                <form id="receiptForm" action="/generate-receipt" method="POST">
                    <table class="product-list">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Remarks</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="productList">
                            <!-- Products will be added here -->
                        </tbody>
                    </table>

                    <div class="total-section">
                        Total: RM <span id="totalPrice">0.00</span>
                    </div>

                    <div class="action-buttons">
                        <button type="submit" id="generateReceipt" class="btn btn-primary"
                            style="display: none;">Generate Receipt</button>
                        <button type="button" id="addOrder" class="add-order" style="display: none;">Add Order</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Payment Method Modal -->
    <div id="paymentModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Select Payment Method</h3>
            <div class="payment-options">
                <div class="payment-option" data-method="cash">
                    <div class="payment-icon">💵</div>
                    <div class="payment-label">Cash</div>
                </div>
                <div class="payment-option" data-method="qr">
                    <div class="payment-icon">📱</div>
                    <div class="payment-label">QR</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Add Manage Modal -->
    <div id="quickAddModal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 650px;">
            <span class="close-modal"
                onclick="document.getElementById('quickAddModal').style.display='none'">&times;</span>
            <h3 style="margin-bottom: 16px;">Manage Quick Add</h3>

            <!-- Existing Quick Products -->
            <div style="margin-bottom: 20px;">
                <label class="modal-section-label">Current Shortcuts</label>
                <div id="quickAddList" class="qp-list">
                    <?php if (!empty($quickProducts)): ?>
                        <?php foreach ($quickProducts as $qp): ?>
                            <div class="qp-item" id="qp-<?= $qp['id'] ?>">
                                <div>
                                    <span class="qp-item-label"><?= htmlspecialchars($qp['label']) ?></span>
                                    <span class="qp-item-details"><?= htmlspecialchars($qp['category']) ?> / <?= htmlspecialchars($qp['type']) ?> <?= $qp['subtype'] ? ' / ' . htmlspecialchars($qp['subtype']) : '' ?> — Qty: <?= $qp['quantity'] ?></span>
                                </div>
                                <button type="button" onclick="removeQuickProduct(<?= $qp['id'] ?>)"
                                    class="qp-remove-btn" title="Remove">&times;</button>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="qp-item-details">No shortcuts yet.</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Add New Quick Product Form -->
            <div class="add-shortcut-section">
                <label class="modal-section-label">Add New Shortcut</label>
                <div class="modal-grid">
                    <select id="qpCategory" class="modal-input">
                        <option value="">Select category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat['name']) ?>"><?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select id="qpType" class="modal-input">
                        <option value="">Select type</option>
                    </select>
                    <select id="qpSubtype" class="modal-input">
                        <option value="">Select subtype</option>
                    </select>
                    <input type="number" id="qpQuantity" placeholder="Quantity" value="1" class="modal-input">
                    <input type="number" id="qpPrice" placeholder="Price" step="0.01" class="modal-input">
                    <input type="text" id="qpLabel" placeholder="Button Label (auto-filled)" class="modal-input">
                </div>
                <button type="button" onclick="addQuickProduct()" class="btn-primary"
                    style="margin-top: 12px; width: 100%; padding: 10px; border: none; border-radius: 6px; font-size: 14px; font-weight: 500; cursor: pointer; font-family: inherit;">Add
                    Shortcut</button>
            </div>
        </div>
    </div>

    <script>
        const rawProducts = <?= json_encode($products) ?>;
    </script>
    <script src="/js/receipt.js"></script>
</body>

</html>