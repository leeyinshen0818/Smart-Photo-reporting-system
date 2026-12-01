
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

/* ---------- Quick Add dialog: "My shortcuts" and "Add new" ---------- */
// Same endpoints and POST fields as before: /add-quick-product (category, type, subtype,
// quantity, price, label) and /remove-quick-product/{id}. Nothing here touches the cart.

let qaLabelEdited = false;

function qaEl(id) {
    return document.getElementById(id);
}

function qaAutoLabel() {
    const type = qaEl('qpType').value;
    const subtype = qaEl('qpSubtype').value;
    const price = qaEl('qpPrice').value;
    return type ? type + (subtype ? ' ' + subtype : '') + ' — RM' + (price || '0') : '';
}

function qaRefreshLabel() {
    if (!qaLabelEdited) {
        qaEl('qpLabel').value = qaAutoLabel();
    }
}

function openQuickAddDialog() {
    qaEl('quickAddModal').style.display = 'flex';
    showQaTab('list');
    qaEl('qaTabList').focus();
}

function closeQuickAddDialog() {
    qaEl('quickAddModal').style.display = 'none';
    const manage = qaEl('quickAddManageBtn');
    if (manage) {
        manage.focus();
    }
}

function isQuickAddDialogOpen() {
    const modal = qaEl('quickAddModal');
    return !!modal && modal.style.display === 'flex';
}

function showQaTab(which) {
    const onList = which === 'list';
    [['qaTabList', onList], ['qaTabAdd', !onList]].forEach(([id, on]) => {
        const tab = qaEl(id);
        tab.classList.toggle('active', on);
        tab.setAttribute('aria-selected', on ? 'true' : 'false');
        tab.tabIndex = on ? 0 : -1;
    });
    qaEl('qaPanelList').hidden = !onList;
    qaEl('qaPanelAdd').hidden = onList;
    qaEl('qaShowAdd').hidden = !onList;
    qaEl('qaSubmit').hidden = onList;
    qaEl('qaFootHint').textContent = onList
        ? 'Shortcuts appear as Quick Add buttons on this page.'
        : 'Fill in the details, then press Add shortcut.';
}

function qaUpdateCount() {
    const count = document.querySelectorAll('#quickAddList .qp-item').length;
    qaEl('qaCount').textContent = String(count);
    qaEl('qaEmpty').hidden = count > 0;
    const posEmpty = qaEl('quickAddEmpty');
    if (posEmpty) {
        posEmpty.hidden = document.querySelectorAll('#quickAddButtons .quick-add-btn').length > 0;
    }
}

function setQaError(fieldId, message) {
    const error = qaEl(fieldId + 'Error');
    error.textContent = message || '';
    error.hidden = !message;
    const field = qaEl(fieldId);
    if (field) {
        if (message) {
            field.setAttribute('aria-invalid', 'true');
        } else {
            field.removeAttribute('aria-invalid');
        }
    }
}

function validateQaForm() {
    const quantity = qaEl('qpQuantity').value.trim();
    const price = qaEl('qpPrice').value.trim();
    const errors = {
        qpCategory: qaEl('qpCategory').value ? '' : 'Choose a category.',
        qpType: qaEl('qpType').value ? '' : 'Choose a type.',
        qpQuantity: /^\d+$/.test(quantity) && parseInt(quantity, 10) >= 1 ? '' : 'Enter a whole number of 1 or more.',
        qpPrice: price !== '' && /^\d+(\.\d{1,2})?$/.test(price) ? '' : 'Enter the price in RM, for example 15 or 15.50.',
        qpLabel: qaEl('qpLabel').value.trim() ? '' : 'Enter the text for the button.',
    };
    let first = null;
    Object.keys(errors).forEach((id) => {
        setQaError(id, errors[id]);
        if (errors[id] && !first) {
            first = id;
        }
    });
    if (first) {
        qaEl(first).focus();
    }
    return !first;
}

function buildQaRow(id, item) {
    const row = document.createElement('div');
    row.className = 'qp-item';
    row.id = 'qp-' + id;
    row.dataset.id = String(id);
    row.dataset.label = item.label;
    row.dataset.price = Number(item.price).toFixed(2);

    const text = document.createElement('div');
    text.className = 'qp-item-text';
    const label = document.createElement('span');
    label.className = 'qp-item-label';
    label.textContent = item.label;
    const details = document.createElement('span');
    details.className = 'qp-item-details';
    details.textContent = item.category + ' / ' + item.type + (item.subtype ? ' / ' + item.subtype : '') + ' — Qty: ' + item.quantity;
    text.append(label, details);

    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'remove-btn qp-remove';
    remove.dataset.id = String(id);
    remove.setAttribute('aria-label', 'Remove shortcut ' + item.label);
    remove.textContent = 'Remove';

    row.append(text, remove);
    return row;
}

function addQuickProduct(event) {
    if (event) {
        event.preventDefault();
    }
    setQaError('qpForm', '');
    qaRefreshLabel();
    if (!validateQaForm()) {
        return;
    }

    const item = {
        category: qaEl('qpCategory').value,
        type: qaEl('qpType').value,
        subtype: qaEl('qpSubtype').value,
        quantity: parseInt(qaEl('qpQuantity').value, 10),
        price: parseFloat(qaEl('qpPrice').value),
        label: qaEl('qpLabel').value.trim(),
    };

    const formData = new FormData();
    formData.append('category', item.category);
    formData.append('type', item.type);
    formData.append('subtype', item.subtype);
    formData.append('quantity', item.quantity);
    formData.append('price', item.price);
    formData.append('label', item.label);

    const submit = qaEl('qaSubmit');
    submit.disabled = true;
    fetch('/add-quick-product', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                setQaError('qpForm', 'The shortcut was not saved: ' + (data.message || 'please try again.'));
                return;
            }
            if (!data.id) {
                window.location.reload(); // older server reply without an id: show the saved list
                return;
            }

            // New row in "My shortcuts" (highlighted) and a new Quick Add button on the page.
            const row = buildQaRow(data.id, item);
            qaEl('quickAddList').insertBefore(row, qaEl('qaEmpty'));

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'quick-add-btn';
            button.dataset.qpId = String(data.id);
            button.setAttribute('data-quick', JSON.stringify({
                category: item.category, type: item.type, subtype: item.subtype, quantity: item.quantity, price: item.price,
            }));
            button.textContent = item.label;
            bindQuickAddButton(button);
            qaEl('quickAddButtons').appendChild(button);

            qaEl('qaForm').reset();
            qaEl('qpType').innerHTML = '<option value="">Select type</option>';
            qaEl('qpSubtype').innerHTML = '<option value="">Select subtype</option>';
            qaEl('qpQuantity').value = '1';
            qaLabelEdited = false;
            qaUpdateCount();
            showQaTab('list');
            document.querySelectorAll('#quickAddList .qp-item--new').forEach(el => el.classList.remove('qp-item--new'));
            row.classList.add('qp-item--new');
            row.scrollIntoView({ block: 'nearest' });
            qaEl('qaTabList').focus();
        })
        .catch(() => setQaError('qpForm', 'The shortcut was not saved. Please check the connection and try again.'))
        .finally(() => { submit.disabled = false; });
}

function removeQuickProduct(id) {
    const row = qaEl('qp-' + id);
    if (!row) {
        return;
    }
    // Same pattern as Delete on Sales History and Remove on Products: name the item, then confirm.
    const message = 'Remove the shortcut "' + row.dataset.label + '" (RM ' + row.dataset.price + ')?\n\n'
        + 'Its Quick Add button will disappear from this page. This action cannot be undone.';
    if (!confirm(message)) {
        return;
    }

    fetch('/remove-quick-product/' + encodeURIComponent(id), { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                row.remove();
                const button = document.querySelector('#quickAddButtons .quick-add-btn[data-qp-id="' + CSS.escape(String(id)) + '"]');
                if (button) {
                    button.remove();
                }
                qaUpdateCount();
            } else {
                alert('Failed to remove shortcut.');
            }
        })
        .catch(() => alert('Error removing shortcut.'));
}

function initQuickAddDialog() {
    const modal = qaEl('quickAddModal');
    if (!modal) {
        return;
    }
    qaEl('quickAddManageBtn').addEventListener('click', openQuickAddDialog);
    qaEl('qaClose').addEventListener('click', closeQuickAddDialog);
    qaEl('qaTabList').addEventListener('click', () => showQaTab('list'));
    qaEl('qaTabAdd').addEventListener('click', () => { showQaTab('add'); qaEl('qpCategory').focus(); });
    qaEl('qaShowAdd').addEventListener('click', () => { showQaTab('add'); qaEl('qpCategory').focus(); });
    qaEl('qaForm').addEventListener('submit', addQuickProduct);

    // Left / right arrows move between the two tabs.
    [qaEl('qaTabList'), qaEl('qaTabAdd')].forEach(tab => tab.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
            e.preventDefault();
            const toAdd = tab.id === 'qaTabList';
            showQaTab(toAdd ? 'add' : 'list');
            qaEl(toAdd ? 'qaTabAdd' : 'qaTabList').focus();
        }
    }));

    qaEl('quickAddList').addEventListener('click', (e) => {
        const button = e.target.closest('.qp-remove');
        if (button) {
            removeQuickProduct(button.dataset.id);
        }
    });

    ['qpType', 'qpSubtype', 'qpPrice'].forEach(id => {
        qaEl(id).addEventListener('change', qaRefreshLabel);
        qaEl(id).addEventListener('input', qaRefreshLabel);
    });
    qaEl('qpLabel').addEventListener('input', () => {
        qaLabelEdited = qaEl('qpLabel').value.trim() !== '';
    });
    // Clear a field's message as soon as it is corrected.
    ['qpCategory', 'qpType', 'qpQuantity', 'qpPrice', 'qpLabel'].forEach(id => {
        qaEl(id).addEventListener('input', () => setQaError(id, ''));
        qaEl(id).addEventListener('change', () => setQaError(id, ''));
    });

    // Esc closes; Tab stays inside the dialog while it is open.
    document.addEventListener('keydown', (e) => {
        if (!isQuickAddDialogOpen()) {
            return;
        }
        if (e.key === 'Escape') {
            e.preventDefault();
            closeQuickAddDialog();
        } else if (e.key === 'Tab') {
            const focusable = [...modal.querySelectorAll('button, select, input, [tabindex="0"]')]
                .filter(el => !el.disabled && !el.closest('[hidden]') && el.getClientRects().length > 0);
            if (!focusable.length) {
                return;
            }
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    });
}

// A Quick Add button adds its item to the cart (unchanged behaviour, shared by new buttons).
function bindQuickAddButton(button) {
    button.addEventListener('click', function () {
        let data;
        try {
            data = JSON.parse(this.getAttribute('data-quick'));
        } catch (err) {
            alert('This Quick Add button is not set up correctly.');
            return;
        }
        quickAdd(
            String(data.category || ''),
            String(data.type || ''),
            String(data.subtype || ''),
            Number(data.quantity),
            Number(data.price)
        );
    });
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
    tbody.replaceChildren();
    totalPrice = 0;

    // Rows are built with DOM methods (textContent / .value), never innerHTML, so quotes,
    // < > & or line breaks in remarks or names are shown and saved exactly as typed.
    const textCell = (text) => {
        const td = document.createElement('td');
        td.textContent = text;
        return td;
    };
    const hiddenInput = (name, value) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = (value === undefined || value === null) ? '' : String(value);
        return input;
    };
    const rowButton = (label, onClick, color) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'remove-product';
        button.textContent = label;
        if (color) {
            button.style.color = color;
        }
        button.addEventListener('click', onClick);
        return button;
    };

    products.forEach((product, index) => {
        const row = document.createElement('tr');
        row.appendChild(textCell(product.category));
        row.appendChild(textCell(
            product.type
            + (product.subtype ? ` (${product.subtype})` : '')
            + (product.details ? ` (${product.details})` : '')
        ));
        row.appendChild(textCell(product.quantity));
        row.appendChild(textCell(product.price.toFixed(2)));
        row.appendChild(textCell(product.remarks));

        const actions = document.createElement('td');
        actions.appendChild(rowButton('Duplicate', () => duplicateProduct(index), 'var(--color-primary)'));
        actions.appendChild(document.createTextNode(' '));
        actions.appendChild(rowButton('Remove', () => removeProduct(index)));
        const prefix = `products[${index}]`;
        actions.appendChild(hiddenInput(`${prefix}[category]`, product.category));
        actions.appendChild(hiddenInput(`${prefix}[type]`, product.type));
        actions.appendChild(hiddenInput(`${prefix}[subtype]`, product.subtype));
        actions.appendChild(hiddenInput(`${prefix}[details]`, product.details));
        actions.appendChild(hiddenInput(`${prefix}[quantity]`, product.quantity));
        actions.appendChild(hiddenInput(`${prefix}[price]`, product.price));
        actions.appendChild(hiddenInput(`${prefix}[remarks]`, product.remarks));
        row.appendChild(actions);

        tbody.appendChild(row);
        totalPrice += product.price;
    });

    document.getElementById('totalPrice').textContent = totalPrice.toFixed(2);
    const hasProducts = products.length > 0;
    document.getElementById('generateReceipt').style.display = hasProducts ? 'inline-flex' : 'none';
    document.getElementById('addOrder').style.display = hasProducts ? 'inline-flex' : 'none';

    document.getElementById('generateReceipt').onclick = function (e) {
        e.preventDefault();
        if (products.length > 0 && !isSubmitting) {
            showPaymentModal(false);
        }
    };

    document.getElementById('addOrder').onclick = function (e) {
        e.preventDefault();
        if (products.length > 0 && !isSubmitting) {
            showPaymentModal(true);
        }
    };
}

// Set once the sale is being sent; blocks every further click (double-click protection).
let isSubmitting = false;

function lockSaleButtons() {
    ['generateReceipt', 'addOrder'].forEach(id => {
        const button = document.getElementById(id);
        if (button) {
            button.disabled = true;
            button.style.opacity = '0.6';
            button.style.cursor = 'not-allowed';
        }
    });
    document.querySelectorAll('#paymentModal .payment-option').forEach(option => {
        option.setAttribute('aria-disabled', 'true');
        option.style.pointerEvents = 'none';
        option.style.opacity = '0.6';
    });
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
            if (isSubmitting) {
                return;
            }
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
    if (isSubmitting) {
        return;
    }
    isSubmitting = true;
    lockSaleButtons();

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

// Coming back with the browser Back button can restore this page from memory with the
// buttons still locked and an already-used sale token: reload it to get a fresh page.
window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
        window.location.reload();
    }
});

// Event Listeners
document.addEventListener('DOMContentLoaded', function () {
    initProductsData();

    // Quick Add buttons carry their data as JSON in data-quick (no values inside inline JS).
    document.querySelectorAll('.quick-add-btn[data-quick]').forEach(bindQuickAddButton);

    initQuickAddDialog();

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
