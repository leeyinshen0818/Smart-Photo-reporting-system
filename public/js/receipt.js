
// Global state
let products = [];
let totalPrice = 0;
const productsByCategory = {};

// Initialize data from the global rawProducts variable defined in the view
function initProductsData() {
    if (typeof rawProducts !== 'undefined' && Array.isArray(rawProducts)) {
        rawProducts.forEach(product => {
            if (!productsByCategory[product.category]) {
                productsByCategory[product.category] = [];
            }
            productsByCategory[product.category].push({
                value: product.type,
                label: product.type,
                subType: product.sub_type,
                price: parseFloat(product.price)
            });
        });
    }
}

function quickAdd(category, type, subtype, quantity, price) {
    products.push({
        category,
        type,
        subtype,
        details: '',
        quantity,
        price,
        remarks: ''
    });
    updateProductList();
}

function addQuickProduct() {
    const category = document.getElementById('qpCategory').value;
    const type = document.getElementById('qpType').value;
    const subtype = document.getElementById('qpSubtype').value;
    const quantity = document.getElementById('qpQuantity').value;
    const price = document.getElementById('qpPrice').value;
    let label = document.getElementById('qpLabel').value.trim();

    if (!category || !type) {
        alert('Please select a Category and Type.');
        return;
    }

    // Auto-generate label if empty
    if (!label) {
        label = type + (subtype ? ' ' + subtype : '') + ' — RM' + (price || '0');
    }

    const formData = new FormData();
    formData.append('category', category);
    formData.append('type', type);
    formData.append('subtype', subtype);
    formData.append('quantity', quantity || 1);
    formData.append('price', price || 0);
    formData.append('label', label);

    fetch('/add-quick-product', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                alert('Failed to add shortcut: ' + (data.message || ''));
            }
        })
        .catch(() => alert('Error adding shortcut.'));
}

function removeQuickProduct(id) {
    if (!confirm('Remove this quick add shortcut?')) return;

    fetch('/remove-quick-product/' + id, { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const el = document.getElementById('qp-' + id);
                if (el) el.remove();
            } else {
                alert('Failed to remove shortcut.');
            }
        })
        .catch(() => alert('Error removing shortcut.'));
}

function addProduct() {
    const category = document.getElementById('category').value;
    const typeSelect = document.getElementById('typeSelect');
    const type = typeSelect.value;
    const subtypeSelect = document.getElementById('subtypeSelect');
    const subtype = subtypeSelect.style.display !== 'none' ? subtypeSelect.value : '';
    const quantity = document.getElementById('quantity').value;
    const price = document.getElementById('price').value;
    const remarks = document.getElementById('remarks').value;

    if (!category || !type || !quantity || !price) {
        alert('Please fill in all required fields');
        return;
    }

    // Special handling for mix printing
    let details = '';
    if (category === 'printing' && type === 'mix') {
        const bwQty = document.getElementById('bwQuantity').value || 0;
        const colorQty = document.getElementById('colorQuantity').value || 0;
        if (bwQty <= 0 && colorQty <= 0) {
            alert('Please enter at least one quantity for mix printing');
            return;
        }
        details = `B&W: ${bwQty}, Color: ${colorQty}`;
        // quantity is already handled but logic in original was likely summing them up potentially or strictly relying on inputs
        // In original: quantity = parseInt(bwQty) + parseInt(colorQty);
    }
    
    // Original logic fix for mix printing quantity calculation
    let finalQty = parseInt(quantity);
    if (category === 'printing' && type === 'mix') {
         finalQty = parseInt(document.getElementById('bwQuantity').value || 0) + parseInt(document.getElementById('colorQuantity').value || 0);
    }

    const product = {
        category,
        type,
        subtype,
        details,
        quantity: finalQty,
        price: parseFloat(price),
        remarks
    };

    products.push(product);
    updateProductList();
    resetForm();
}

function removeProduct(index) {
    products.splice(index, 1);
    updateProductList();
}

function duplicateProduct(index) {
    const original = products[index];
    const copy = { ...original };
    products.splice(index + 1, 0, copy);
    updateProductList();
}

function updateProductList() {
    const tbody = document.getElementById('productList');
    tbody.innerHTML = '';
    totalPrice = 0;

    products.forEach((product, index) => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${product.category}</td>
            <td>${product.type}${product.subtype ? ` (${product.subtype})` : ''}${product.details ? ` (${product.details})` : ''}</td>
            <td>${product.quantity}</td>
            <td>${product.price.toFixed(2)}</td>
            <td>${product.remarks}</td>
            <td>
                <button type="button" class="remove-product" onclick="duplicateProduct(${index})" style="color: var(--color-primary);">Duplicate</button>
                <button type="button" class="remove-product" onclick="removeProduct(${index})">Remove</button>
                <input type="hidden" name="products[${index}][category]" value="${product.category}">
                <input type="hidden" name="products[${index}][type]" value="${product.type}">
                <input type="hidden" name="products[${index}][subtype]" value="${product.subtype}">
                <input type="hidden" name="products[${index}][details]" value="${product.details}">
                <input type="hidden" name="products[${index}][quantity]" value="${product.quantity}">
                <input type="hidden" name="products[${index}][price]" value="${product.price}">
                <input type="hidden" name="products[${index}][remarks]" value="${product.remarks}">
            </td>
        `;
        tbody.appendChild(row);
        totalPrice += product.price;
    });

    document.getElementById('totalPrice').textContent = totalPrice.toFixed(2);
    const hasProducts = products.length > 0;
    document.getElementById('generateReceipt').style.display = hasProducts ? 'inline-flex' : 'none';
    document.getElementById('addOrder').style.display = hasProducts ? 'inline-flex' : 'none';

    document.getElementById('generateReceipt').onclick = function (e) {
        e.preventDefault();
        if (products.length > 0) {
            showPaymentModal(false);
        }
    };

    document.getElementById('addOrder').onclick = function (e) {
        e.preventDefault();
        if (products.length > 0) {
            showPaymentModal(true);
        }
    };
}

function resetForm() {
    document.getElementById('category').value = '';
    document.getElementById('typeSelect').innerHTML = '<option value="">Select type</option>';
    document.getElementById('subtypeSelect').innerHTML = '<option value="">Select sub type</option>';
    document.getElementById('quantity').value = '';
    document.getElementById('price').value = '';
    document.getElementById('remarks').value = '';
    document.getElementById('bwQuantity').value = '';
    document.getElementById('colorQuantity').value = '';
    document.getElementById('mixPrintingOptions').classList.add('hidden');
}

function showPaymentModal(skipReceipt = false) {
    const modal = document.getElementById('paymentModal');
    const paymentOptions = modal.querySelectorAll('.payment-option');

    paymentOptions.forEach(option => {
        option.onclick = function () {
            const paymentMethod = this.getAttribute('data-method');
            submitOrder(paymentMethod, skipReceipt);
            closePaymentModal();
        };
    });

    modal.style.display = 'flex';
}

function closePaymentModal() {
    document.getElementById('paymentModal').style.display = 'none';
}

function submitOrder(paymentMethod, skipReceipt = false) {
    const form = document.getElementById('receiptForm');

    // Add payment method to form
    const paymentInput = document.createElement('input');
    paymentInput.type = 'hidden';
    paymentInput.name = 'payment_method';
    paymentInput.value = paymentMethod;
    form.appendChild(paymentInput);

    // Add skip receipt flag if needed
    if (skipReceipt) {
        const skipReceiptInput = document.createElement('input');
        skipReceiptInput.type = 'hidden';
        skipReceiptInput.name = 'skip_receipt';
        skipReceiptInput.value = '1';
        form.appendChild(skipReceiptInput);
    }

    form.submit();
}

// Event Listeners
document.addEventListener('DOMContentLoaded', function () {
    initProductsData();

    // Modal close logic
    const modal = document.getElementById('paymentModal');
    const closeBtn = document.querySelector('.close-modal');

    if (modal && closeBtn) {
        window.onclick = function (event) {
            if (event.target == modal) {
                closePaymentModal();
            }
        }
        closeBtn.onclick = function () {
            closePaymentModal();
        }
    }

    // Quick Add Modal Cascading Dropdowns
    const qpCategory = document.getElementById('qpCategory');
    if (qpCategory) {
        qpCategory.addEventListener('change', function () {
            const category = this.value;
            const typeSelect = document.getElementById('qpType');
            const subtypeSelect = document.getElementById('qpSubtype');
            typeSelect.innerHTML = '<option value="">Select type</option>';
            subtypeSelect.innerHTML = '<option value="">Select subtype</option>';
    
            if (category) {
                fetch('/get-types?category=' + encodeURIComponent(category))
                    .then(res => res.json())
                    .then(types => {
                        types.forEach(t => {
                            const opt = document.createElement('option');
                            opt.value = t.type;
                            opt.textContent = t.type;
                            typeSelect.appendChild(opt);
                        });
                    });
            }
        });
    }

    const qpType = document.getElementById('qpType');
    if (qpType) {
        qpType.addEventListener('change', function () {
            const category = document.getElementById('qpCategory').value;
            const type = this.value;
            const subtypeSelect = document.getElementById('qpSubtype');
            subtypeSelect.innerHTML = '<option value="">Select subtype</option>';
    
            if (category && type) {
                fetch('/get-subtypes?category=' + encodeURIComponent(category) + '&type=' + encodeURIComponent(type))
                    .then(res => res.json())
                    .then(subtypes => {
                        subtypes.forEach(s => {
                            if (s.sub_type) {
                                const opt = document.createElement('option');
                                opt.value = s.sub_type;
                                opt.textContent = s.sub_type;
                                subtypeSelect.appendChild(opt);
                            }
                        });
                    });
            }
        });
    }

    // Main Form Cascading Dropdowns
    const categorySelect = document.getElementById('category');
    if (categorySelect) {
        categorySelect.addEventListener('change', function () {
            const category = this.value;
            const typeSelect = document.getElementById('typeSelect');
            const subtypeSelect = document.getElementById('subtypeSelect');
    
            // Reset type and subtype dropdowns
            typeSelect.innerHTML = '<option value="">Select type</option>';
            subtypeSelect.innerHTML = '<option value="">Select sub type</option>';
    
            if (category) {
                fetch(`/get-types?category=${encodeURIComponent(category)}`)
                    .then(response => response.json())
                    .then(types => {
                        types.forEach(type => {
                            const option = document.createElement('option');
                            option.value = type.type;
                            option.textContent = type.type;
                            typeSelect.appendChild(option);
                        });
                    });
            }
        });
    }

    const typeSelect = document.getElementById('typeSelect');
    if (typeSelect) {
        typeSelect.addEventListener('change', function () {
            const category = document.getElementById('category').value;
            const type = this.value;
            const subtypeSelect = document.getElementById('subtypeSelect');
    
            // Reset subtype dropdown
            subtypeSelect.innerHTML = '<option value="">Select sub type</option>';
    
            if (category && type) {
                fetch(`/get-subtypes?category=${encodeURIComponent(category)}&type=${encodeURIComponent(type)}`)
                    .then(response => response.json())
                    .then(subtypes => {
                        // Show subtype select if there are subtypes
                        if (subtypes.length > 0) {
                            subtypeSelect.parentElement.style.display = 'block';
                            subtypes.forEach(subtype => {
                                if (subtype.sub_type) {  // Only add if sub_type is not empty
                                    const option = document.createElement('option');
                                    option.value = subtype.sub_type;
                                    option.textContent = subtype.sub_type;
                                    subtypeSelect.appendChild(option);
                                }
                            });
                        } else {
                            subtypeSelect.parentElement.style.display = 'none';
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching subtypes:', error);
                        subtypeSelect.parentElement.style.display = 'none';
                    });
            } else {
                subtypeSelect.parentElement.style.display = 'none';
            }
        });
    }
});
