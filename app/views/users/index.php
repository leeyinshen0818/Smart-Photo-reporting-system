<!DOCTYPE html>
<html>

<head>
    <?php $pageTitle = 'Smart Photo and Watches'; include __DIR__ . '/../partials/head.php'; ?>
</head>

<body>
    <!-- Sidebar -->
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Receipt Generator</h1>
        </div>

        <div class="form-container-split pos-layout">
            <!-- Left Section: Add Product Form -->
            <div class="product-form-section">
                <div class="section-title">Add Product</div>

                <!-- Quick Add Buttons -->
                <div class="quick-add-section">
                    <div class="quick-add-header">
                        <span class="quick-add-label" id="quickAddLabel">Quick Add</span>
                        <button type="button" id="quickAddManageBtn"
                            class="quick-add-manage-btn" title="Manage Quick Add" aria-label="Manage Quick Add shortcuts">⚙ Manage</button>
                    </div>
                    <div class="quick-add-buttons" id="quickAddButtons" role="group" aria-labelledby="quickAddLabel">
                        <?php if (!empty($quickProducts)): ?>
                            <?php foreach ($quickProducts as $qp): ?>
                                <button type="button" class="quick-add-btn" data-qp-id="<?= (int) $qp['id'] ?>"
                                    data-quick="<?= htmlspecialchars(json_encode([
                                        'category' => (string) $qp['category'],
                                        'type' => (string) $qp['type'],
                                        'subtype' => (string) ($qp['subtype'] ?? ''),
                                        'quantity' => (int) $qp['quantity'],
                                        'price' => (float) $qp['price'],
                                    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($qp['label']) ?></button>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="quick-add-empty" id="quickAddEmpty">No quick products yet. Click ⚙ to add.</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="productForm" class="pos-form">
                    <div class="form-group fg-category">
                        <label for="category">Category</label>
                        <select name="category" id="category" required>
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= htmlspecialchars($category['name']) ?>">
                                    <?= htmlspecialchars($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group fg-type">
                        <label for="typeSelect">Type</label>
                        <select name="type" id="typeSelect" required>
                            <option value="">Select type</option>
                        </select>
                    </div>

                    <div class="form-group fg-subtype">
                        <label for="subtypeSelect">Sub Type</label>
                        <select name="sub_type" id="subtypeSelect">
                            <option value="">Select sub type</option>
                        </select>
                    </div>

                    <!-- Only keep the mix printing options -->
                    <div id="mixPrintingOptions" class="sub-options hidden">
                        <div class="form-group">
                            <label for="bwQuantity">Black &amp; White Quantity</label>
                            <input type="number" name="bw_quantity" id="bwQuantity" min="0">
                        </div>
                        <div class="form-group">
                            <label for="colorQuantity">Color Quantity</label>
                            <input type="number" name="color_quantity" id="colorQuantity" min="0">
                        </div>
                    </div>

                    <div class="form-group fg-quantity">
                        <label for="quantity">Quantity</label>
                        <input type="number" id="quantity" name="quantity" min="1" required>
                    </div>

                    <div class="form-group fg-price">
                        <label for="price">Price (RM, line total)</label>
                        <input type="number" id="price" name="price" step="0.01" required>
                    </div>

                    <div class="form-group fg-remarks">
                        <label for="remarks">Remarks</label>
                        <textarea id="remarks" name="remarks" rows="1"></textarea>
                    </div>

                    <button type="button" class="add-product" onclick="addProduct()">Add Product</button>
                </div>
            </div>

            <!-- Right Section: Product List -->
            <div class="product-list-section">
                <div class="section-title">Product List</div>
                <form id="receiptForm" action="/generate-receipt" method="POST">
                    <!-- Single-use token: a refresh or re-submit of this sale cannot save it twice. -->
                    <input type="hidden" name="sale_token" value="<?= htmlspecialchars($saleToken, ENT_QUOTES, 'UTF-8') ?>">
                    <table class="product-list cart-table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Type</th>
                                <th class="num">Qty</th>
                                <th class="num">Price (RM)</th>
                                <th>Remarks</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="productList"></tbody>
                    </table>
                    <p class="empty-state cart-empty">No items yet. Use Quick Add or Add Product.</p>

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
            <span class="close-modal" aria-label="Close">&times;</span>
            <h3>Select Payment Method</h3>
            <div class="payment-options">
                <button type="button" class="payment-option" data-method="cash" aria-label="Pay by cash">
                    <span class="payment-icon" aria-hidden="true">💵</span>
                    <span class="payment-label">Cash</span>
                </button>
                <button type="button" class="payment-option" data-method="qr" aria-label="Pay by QR">
                    <span class="payment-icon" aria-hidden="true">📱</span>
                    <span class="payment-label">QR</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Quick Add Manage Modal: fixed header (title + Close), scrolling body, fixed footer -->
    <div id="quickAddModal" class="modal qa-modal" style="display: none;">
        <div class="modal-content modal-content--wide qa-dialog" role="dialog" aria-modal="true" aria-labelledby="qaTitle">
            <div class="qa-head">
                <h3 id="qaTitle">Manage Quick Add</h3>
                <button type="button" class="view-btn view-btn--secondary" id="qaClose">Close</button>
            </div>

            <div class="nav-tabs qa-tabs" role="tablist" aria-label="Quick Add">
                <button type="button" class="nav-tab active" role="tab" id="qaTabList" aria-selected="true" aria-controls="qaPanelList">
                    My shortcuts (<span id="qaCount"><?= count($quickProducts ?? []) ?></span>)
                </button>
                <button type="button" class="nav-tab" role="tab" id="qaTabAdd" aria-selected="false" aria-controls="qaPanelAdd" tabindex="-1">Add new</button>
            </div>

            <div class="qa-body">
                <!-- My shortcuts -->
                <div id="qaPanelList" class="qa-panel" role="tabpanel" aria-labelledby="qaTabList">
                    <div id="quickAddList" class="table-scroll qa-scroll" tabindex="0" aria-label="My shortcuts">
                        <?php foreach ($quickProducts ?? [] as $qp): ?>
                            <div class="qp-item" id="qp-<?= (int) $qp['id'] ?>" data-id="<?= (int) $qp['id'] ?>"
                                data-label="<?= htmlspecialchars($qp['label'], ENT_QUOTES, 'UTF-8') ?>"
                                data-price="<?= htmlspecialchars(number_format((float) $qp['price'], 2, '.', ''), ENT_QUOTES, 'UTF-8') ?>">
                                <div class="qp-item-text">
                                    <span class="qp-item-label"><?= htmlspecialchars($qp['label']) ?></span>
                                    <span class="qp-item-details"><?= htmlspecialchars($qp['category']) ?> / <?= htmlspecialchars($qp['type']) ?><?= $qp['subtype'] ? ' / ' . htmlspecialchars($qp['subtype']) : '' ?> — Qty: <?= (int) $qp['quantity'] ?></span>
                                </div>
                                <button type="button" class="remove-btn qp-remove" data-id="<?= (int) $qp['id'] ?>"
                                    aria-label="Remove shortcut <?= htmlspecialchars($qp['label'], ENT_QUOTES, 'UTF-8') ?>">Remove</button>
                            </div>
                        <?php endforeach; ?>
                        <p class="empty-state qa-empty" id="qaEmpty"<?= empty($quickProducts) ? '' : ' hidden' ?>>No shortcuts yet. Use "Add new" to make one.</p>
                    </div>
                </div>

                <!-- Add new -->
                <div id="qaPanelAdd" class="qa-panel" role="tabpanel" aria-labelledby="qaTabAdd" hidden>
                    <form id="qaForm" class="qa-form" novalidate>
                        <div class="form-group">
                            <label for="qpCategory">Category</label>
                            <select id="qpCategory" aria-describedby="qpCategoryError">
                                <option value="">Select category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat['name']) ?>"><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="qa-error" id="qpCategoryError" hidden></p>
                        </div>
                        <div class="form-group">
                            <label for="qpType">Type</label>
                            <select id="qpType" aria-describedby="qpTypeError">
                                <option value="">Select type</option>
                            </select>
                            <p class="qa-error" id="qpTypeError" hidden></p>
                        </div>
                        <div class="form-group">
                            <label for="qpSubtype">Subtype (optional)</label>
                            <select id="qpSubtype">
                                <option value="">Select subtype</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="qpQuantity">Quantity</label>
                            <input type="number" id="qpQuantity" value="1" min="1" step="1" inputmode="numeric" aria-describedby="qpQuantityError">
                            <p class="qa-error" id="qpQuantityError" hidden></p>
                        </div>
                        <div class="form-group">
                            <label for="qpPrice">Price (RM)</label>
                            <input type="number" id="qpPrice" min="0" step="0.01" inputmode="decimal" aria-describedby="qpPriceError">
                            <p class="qa-error" id="qpPriceError" hidden></p>
                        </div>
                        <div class="form-group qa-form__wide">
                            <label for="qpLabel">Button label (filled in for you; you can change it)</label>
                            <input type="text" id="qpLabel" maxlength="150" aria-describedby="qpLabelError">
                            <p class="qa-error" id="qpLabelError" hidden></p>
                        </div>
                        <p class="qa-error qa-form__wide" id="qpFormError" role="alert" hidden></p>
                    </form>
                </div>
            </div>

            <div class="qa-foot">
                <span class="hint" id="qaFootHint">Shortcuts appear as Quick Add buttons on this page.</span>
                <button type="button" class="btn btn-primary" id="qaShowAdd">Add new shortcut</button>
                <button type="submit" form="qaForm" class="btn btn-primary" id="qaSubmit" hidden>Add shortcut</button>
            </div>
        </div>
    </div>

    <script>
        const rawProducts = <?= json_encode($products, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="/js/receipt.js"></script>
</body>

</html>