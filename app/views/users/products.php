<!DOCTYPE html>
<html>

<head>
    <title>Product Management</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/style.css">
</head>

<body>
    <!-- Sidebar -->
    <!-- Sidebar -->
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <div class="main-content">
        <div class="header">
            <h1>Product Management</h1>
        </div>

        <div class="nav-tabs">
            <div class="nav-tab <?= $activeTab === 'categories' ? 'active' : '' ?>" onclick="switchTab('categories')">
                Categories</div>
            <div class="nav-tab <?= $activeTab === 'products' ? 'active' : '' ?>" onclick="switchTab('products')">
                Products</div>
        </div>

        <!-- Categories Tab -->
        <div id="categories-tab" class="tab-content <?= $activeTab === 'categories' ? 'active' : '' ?>">
            <div class="split-container">
                <div class="form-container">
                    <div class="section-title">Add Category</div>
                    <form action="/add-category" method="POST">
                        <div class="form-group">
                            <label>Category Name</label>
                            <input type="text" name="category_name" required placeholder="Enter category name">
                        </div>
                        <button type="submit" class="submit-btn">Add Category</button>
                    </form>
                </div>

                <div class="list-container">
                    <div class="section-title">Categories List</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th width="200">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($categories)): ?>
                                <?php foreach ($categories as $category): ?>
                                    <tr>
                                        <td>
                                            <span class="category-name"
                                                id="name-<?= $category['id'] ?>"><?= htmlspecialchars($category['name']) ?></span>
                                            <input type="text" class="edit-input" id="input-<?= $category['id'] ?>"
                                                value="<?= htmlspecialchars($category['name']) ?>" style="display: none;">
                                        </td>
                                        <td class="action-buttons-cell">
                                            <div class="button-group">
                                                <button class="edit-btn"
                                                    onclick="toggleEdit(<?= $category['id'] ?>)">Edit</button>
                                                <button class="save-btn" onclick="saveCategory(<?= $category['id'] ?>)"
                                                    style="display: none;">Save</button>
                                                <button class="remove-btn"
                                                    onclick="removeCategory(<?= $category['id'] ?>)">Remove</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="2" class="empty-state">No categories found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Products Tab -->
        <div id="products-tab" class="tab-content <?= $activeTab === 'products' ? 'active' : '' ?>">
            <div class="split-container">
                <div class="form-container">
                    <div class="section-title">Add Product</div>
                    <form action="/add-product" method="POST">
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= $category['id'] ?>"><?= htmlspecialchars($category['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Type</label>
                            <input type="text" name="type" required placeholder="Enter type">
                        </div>
                        <div class="form-group">
                            <label>Sub Type</label>
                            <input type="text" name="sub_type" placeholder="Enter sub type">
                        </div>
                        <input type="hidden" name="price" value="0">
                        <button type="submit" class="submit-btn">Add Product</button>
                    </form>
                </div>

                <div class="list-container">
                    <div class="section-title">Products List</div>

                    <div class="filter-section">
                        <select id="categoryFilter" onchange="filterProducts()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= htmlspecialchars($category['name']) ?>">
                                    <?= htmlspecialchars($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Sub Type</th>
                                <th width="200">Action</th>
                            </tr>
                        </thead>
                        <tbody id="productTableBody">
                            <?php if (!empty($products)): ?>
                                <?php foreach ($products as $product): ?>
                                    <tr data-category="<?= htmlspecialchars($product['category']) ?>">
                                        <td><?= htmlspecialchars($product['category']) ?></td>
                                        <td>
                                            <span class="product-type"
                                                id="type-<?= $product['id'] ?>"><?= htmlspecialchars($product['type']) ?></span>
                                            <input type="text" class="edit-input" id="type-input-<?= $product['id'] ?>"
                                                value="<?= htmlspecialchars($product['type']) ?>" style="display: none;">
                                        </td>
                                        <td>
                                            <span class="product-subtype" id="subtype-<?= $product['id'] ?>">
                                                <?= $product['sub_type'] === null || $product['sub_type'] === '' ? '-' : htmlspecialchars($product['sub_type']) ?>
                                            </span>
                                            <input type="text" class="edit-input" id="subtype-input-<?= $product['id'] ?>"
                                                value="<?= htmlspecialchars($product['sub_type'] ?? '') ?>"
                                                style="display: none;">
                                        </td>
                                        <td class="action-buttons-cell">
                                            <div class="button-group">
                                                <button class="edit-btn"
                                                    onclick="toggleProductEdit(<?= $product['id'] ?>)">Edit</button>
                                                <button class="save-btn" onclick="saveProduct(<?= $product['id'] ?>)"
                                                    style="display: none;">Save</button>
                                                <button class="remove-btn"
                                                    onclick="removeProduct(<?= $product['id'] ?>)">Remove</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr id="emptyRow">
                                    <td colspan="4" class="empty-state">No products found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Update URL with new tab
            const newUrl = new URL(window.location.href);
            newUrl.searchParams.set('tab', tabName);
            window.history.pushState({}, '', newUrl);

            // Existing tab switching code
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.nav-tab').forEach(tab => {
                tab.classList.remove('active');
            });

            document.getElementById(tabName + '-tab').classList.add('active');
            document.querySelector(`.nav-tab[onclick="switchTab('${tabName}')"]`).classList.add('active');
        }

        function removeProduct(id) {
            if (confirm('Are you sure you want to remove this product? This action cannot be undone.')) {
                window.location.href = '/remove-product/' + id;
            }
        }

        function removeCategory(id) {
            if (confirm('Are you sure you want to remove this category? All associated products will also be removed. This action cannot be undone.')) {
                window.location.href = '/remove-category/' + id;
            }
        }

        function filterProducts() {
            const selectedCategory = document.getElementById('categoryFilter').value;
            const rows = document.querySelectorAll('#productTableBody tr:not(#emptyRow)');
            let visibleCount = 0;

            rows.forEach(row => {
                const category = row.getAttribute('data-category');
                if (!selectedCategory || category === selectedCategory) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Show/hide empty state message
            const emptyRow = document.getElementById('emptyRow');
            if (emptyRow) {
                emptyRow.style.display = visibleCount === 0 ? '' : 'none';
            }
        }

        function toggleEdit(id) {
            const nameSpan = document.getElementById(`name-${id}`);
            const inputField = document.getElementById(`input-${id}`);
            const editBtn = nameSpan.parentElement.nextElementSibling.querySelector('.edit-btn');
            const saveBtn = nameSpan.parentElement.nextElementSibling.querySelector('.save-btn');

            nameSpan.style.display = 'none';
            inputField.style.display = 'block';
            editBtn.style.display = 'none';
            saveBtn.style.display = 'inline-block';

            inputField.focus();
        }

        function saveCategory(id) {
            const inputField = document.getElementById(`input-${id}`);
            const newName = inputField.value.trim();

            if (newName === '') {
                alert('Category name cannot be empty');
                return;
            }

            if (!confirm('Are you sure you want to update this category name?')) {
                return;
            }

            // Send AJAX request to update category
            fetch('/update-category', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id=${id}&name=${encodeURIComponent(newName)}`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const nameSpan = document.getElementById(`name-${id}`);
                        const editBtn = nameSpan.parentElement.nextElementSibling.querySelector('.edit-btn');
                        const saveBtn = nameSpan.parentElement.nextElementSibling.querySelector('.save-btn');

                        nameSpan.textContent = newName;
                        nameSpan.style.display = 'block';
                        inputField.style.display = 'none';
                        editBtn.style.display = 'inline-block';
                        saveBtn.style.display = 'none';
                    } else {
                        alert('Failed to update category');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to update category');
                });
        }

        function toggleProductEdit(id) {
            // Get all elements
            const typeSpan = document.getElementById(`type-${id}`);
            const typeInput = document.getElementById(`type-input-${id}`);
            const subtypeSpan = document.getElementById(`subtype-${id}`);
            const subtypeInput = document.getElementById(`subtype-input-${id}`);
            const row = typeSpan.closest('tr');
            const editBtn = row.querySelector('.edit-btn');
            const saveBtn = row.querySelector('.save-btn');

            // Toggle visibility
            typeSpan.style.display = 'none';
            typeInput.style.display = 'block';
            subtypeSpan.style.display = 'none';
            subtypeInput.style.display = 'block';
            editBtn.style.display = 'none';
            saveBtn.style.display = 'inline-block';

            // Focus on type input
            typeInput.focus();
        }

        function saveProduct(id) {
            const typeInput = document.getElementById(`type-input-${id}`);
            const subtypeInput = document.getElementById(`subtype-input-${id}`);
            const newType = typeInput.value.trim();
            const newSubtype = subtypeInput.value.trim();

            if (newType === '') {
                alert('Type cannot be empty');
                return;
            }

            if (!confirm('Are you sure you want to update this product?')) {
                return;
            }

            fetch('/update-product', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id=${id}&type=${encodeURIComponent(newType)}&sub_type=${encodeURIComponent(newSubtype)}`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const typeSpan = document.getElementById(`type-${id}`);
                        const subtypeSpan = document.getElementById(`subtype-${id}`);
                        const row = typeSpan.closest('tr');
                        const editBtn = row.querySelector('.edit-btn');
                        const saveBtn = row.querySelector('.save-btn');

                        typeSpan.textContent = newType;
                        subtypeSpan.textContent = newSubtype || '-';

                        typeSpan.style.display = 'block';
                        typeInput.style.display = 'none';
                        subtypeSpan.style.display = 'block';
                        subtypeInput.style.display = 'none';
                        editBtn.style.display = 'inline-block';
                        saveBtn.style.display = 'none';
                    } else {
                        alert(data.message || 'Failed to update product');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to update product');
                });
        }
    </script>
</body>

</html>