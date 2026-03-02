const MENU_ENDPOINT = '/Quanly/public/api/customer/menu';
const CART_ENDPOINT = {
    GET: '/Quanly/public/api/customer/cart',
    ADD: '/Quanly/public/api/customer/cart/add',
    UPDATE: '/Quanly/public/api/customer/cart/update',
    REMOVE: '/Quanly/public/api/customer/cart/remove',
    CLEAR: '/Quanly/public/api/customer/cart/clear',
    UPDATE_NOTE: '/Quanly/public/api/customer/cart/update-note',
    SUBMIT: '/Quanly/public/api/customer/cart/submit'
};

const state = {
    items: [],
    filter: 'all',
    cartItems: [],
    totals: {
        subtotal: 0,
        tax: 0,
        service: 0,
        total: 0,
        total_items: 0
    }
};

document.addEventListener('DOMContentLoaded', () => {
    console.log('DOM loaded, initializing customer menu...');
    console.log('CUSTOMER_CONTEXT:', window.CUSTOMER_CONTEXT);
    initializeCustomerMenu();
    ensureTableNumberVisible();
    
    // Debug modal functionality
    const cartModal = document.getElementById('cartModal');
    if (cartModal) {
        cartModal.addEventListener('shown.bs.modal', function () {
            console.log('Cart modal shown');
        });
        
        cartModal.addEventListener('hidden.bs.modal', function () {
            console.log('Cart modal hidden');
        });
    }
    
    // Test button clicks in modal
    document.addEventListener('click', function(e) {
        if (e.target.closest('.modal')) {
            console.log('Click inside modal:', e.target);
        }
    });
    
    // Test API connection
    testAPIConnection();
    
    // Add test button for debugging
    if (window.location.search.includes('debug=1')) {
        addDebugButton();
    }
});

function ensureTableNumberVisible() {
    // Đảm bảo số bàn luôn hiển thị
    const tableInfo = document.querySelector('.table-info');

    
    if (tableInfo) {
        tableInfo.style.display = 'block';
        tableInfo.style.visibility = 'visible';
    }
    
    // Kiểm tra và hiển thị số bàn trong scroll event
    window.addEventListener('scroll', () => {
        if (tableInfo) {
            tableInfo.style.display = 'block';
            tableInfo.style.visibility = 'visible';
        }
        if (tableBadge) {
            tableBadge.style.display = 'block';
            tableBadge.style.visibility = 'visible';
        }
    });
}

async function initializeCustomerMenu() {
    await Promise.all([loadMenuItems(), fetchCartFromServer()]);
    renderCart();
}

async function loadMenuItems() {
    const loadingEl = document.getElementById('menu-loading');
    const gridEl = document.getElementById('menu-grid');
    const emptyEl = document.getElementById('menu-empty');

    if (!loadingEl || !gridEl) return;

    try {
        loadingEl.style.display = 'block';
        gridEl.style.display = 'none';
        emptyEl && (emptyEl.style.display = 'none');

        const response = await fetch(MENU_ENDPOINT);
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        const payload = await response.json();
        if (payload.status !== 'success') {
            throw new Error(payload.message || 'Không thể tải thực đơn');
        }

        state.items = payload.data || [];
        console.log('Loaded menu items:', state.items);
        console.log('First item structure:', state.items[0]);
        buildCategoryFilters();
        renderMenuGrid(state.items);

        loadingEl.style.display = 'none';
        gridEl.style.display = state.items.length ? 'grid' : 'none';
        if (!state.items.length && emptyEl) {
            emptyEl.style.display = 'block';
        }
    } catch (error) {
        console.error('Customer menu error:', error);
        if (loadingEl) {
            loadingEl.innerHTML = `<div class="alert alert-danger">Không thể tải thực đơn. ${error.message}</div>`;
        }
    }
}

function buildCategoryFilters() {
    const container = document.getElementById('categoryFilter');
    if (!container) return;

    // Database schema: DANHMUC (category)
    const categories = Array.from(new Set(state.items.map(item => item.DANHMUC || item.category || 'Khác')));
    container.innerHTML = '';

    const allButton = createCategoryButton('all', 'Tất cả');
    allButton.classList.add('active');
    container.appendChild(allButton);

    categories.forEach(category => {
        container.appendChild(createCategoryButton(category, category));
    });
}

function createCategoryButton(value, label) {
    const button = document.createElement('button');
    button.className = 'btn btn-outline-primary';
    button.dataset.category = value;
    button.textContent = label;
    button.addEventListener('click', () => {
        document.querySelectorAll('#categoryFilter .btn').forEach(btn => btn.classList.remove('active'));
        button.classList.add('active');
        state.filter = value;
        const filtered = value === 'all'
            ? state.items
            : state.items.filter(item => (item.DANHMUC || item.category || 'Khác') === value);
        renderMenuGrid(filtered);
    });
    return button;
}

function renderMenuGrid(items) {
    console.log('Rendering menu grid with items:', items);
    console.log('Number of items:', items.length);
    const gridEl = document.getElementById('menu-grid');
    if (!gridEl) {
        console.error('Menu grid element not found');
        return;
    }

    if (!items.length) {
        console.log('No items to display');
        gridEl.innerHTML = '';
        gridEl.style.display = 'none';
        const emptyEl = document.getElementById('menu-empty');
        if (emptyEl) emptyEl.style.display = 'block';
        return;
    }

    console.log('Rendering', items.length, 'menu items');

    if (window.location.search.includes('debug=1')) {
        alert('Rendering ' + items.length + ' menu items');
    }

    const cards = items.map(item => {
        // Database schema: GIAMON (price)
        const price = formatCurrency(item.GIAMON || item.price || item.GIA || 0);
        const image = resolveImage(item.ANH || item.image || '');
        const description = (item.MOTA || item.description || '').trim();
        const status = item.TRANGTHAI || item.status || '';
        console.log('Processing item:', item);
        // Database schema: MAMON (menu ID)
        const itemId = item.MAMON || item.id || item.ID || 0;
        console.log('Item ID for button:', itemId, 'from item:', item);
        
        // Check if item is available
        const isAvailable = status === 'Còn món';
        const statusClass = isAvailable ? 'available' : 'unavailable';
        const statusText = getStatusText(status);
        const buttonDisabled = !isAvailable ? 'disabled' : '';
        const buttonText = !isAvailable ? '❌ ' + statusText : '🛍 Thêm vào giỏ';
        
        return `
            <div class="menu-item ${statusClass}">
                <img src="${image}" alt="${escapeHtml(item.TENMON || item.name || '')}" loading="lazy" onerror="this.src='/Quanly/public/img/default-food.jpg'">
                <div class="menu-item-content">
                    <h3>${escapeHtml(item.TENMON || item.name || '')}</h3>
                    ${description ? `<p class="menu-description">${escapeHtml(description)}</p>` : ''}
                    <div class="menu-item-status">
                        <span class="status-badge status-${statusClass}">${statusText}</span>
                    </div>
                    <div class="menu-item-footer">
                        <span class="price">${price}</span>
                        <button type="button" class="add-to-cart" data-id="${itemId}" ${buttonDisabled}>${buttonText}</button>
                    </div>
                </div>
            </div>`;
    }).join('');

    gridEl.innerHTML = cards;
    gridEl.style.display = 'grid';

    gridEl.querySelectorAll('.add-to-cart').forEach(button => {
        button.addEventListener('click', (e) => {
            e.preventDefault();
            console.log('Add to cart button clicked');
            
            const id = parseInt(button.dataset.id, 10);
            console.log('Item ID:', id);
            
            const menuItem = state.items.find(item => {
                // Database schema: MAMON (menu ID)
                const itemId = item.MAMON || item.id || item.ID;
                return parseInt(itemId, 10) === id;
            });
            console.log('Found menu item:', menuItem);
            
            if (menuItem) {
                // Check if item is available before adding to cart
                const status = menuItem.TRANGTHAI || menuItem.status || '';
                if (status !== 'Còn món') {
                    alert('Món ăn này hiện không có sẵn: ' + getStatusText(status));
                    return;
                }
                addToCart(menuItem);
            } else {
                console.error('Menu item not found for ID:', id);
                alert('Không tìm thấy món ăn này');
            }
        });
    });
}

async function addToCart(item) {
    console.log('Adding item to cart:', item);
    console.log('Customer context:', window.CUSTOMER_CONTEXT);
    
    const tableId = window.CUSTOMER_CONTEXT?.tableId;
    if (!tableId) {
        alert('Không xác định được bàn.');
        console.error('No table ID found');
        return;
    }

    try {
        // Database schema: MAMON (menu ID)
        const itemId = item.MAMON || item.id || item.ID;
        const formData = new FormData();
        formData.append('table_id', tableId);
        formData.append('id', itemId);
        formData.append('quantity', 1);
        
        console.log('Sending form data:', {
            table_id: tableId,
            id: itemId,
            quantity: 1,
            item_name: item.TENMON || item.name
        });
        
        console.log('Sending request to:', CART_ENDPOINT.ADD);
        console.log('Form data:', {
            table_id: tableId,
            id: item.id,
            quantity: 1
        });

        const response = await fetch(CART_ENDPOINT.ADD, { 
            method: 'POST', 
            body: formData 
        });
        
        console.log('Response status:', response.status);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const payload = await response.json();
        console.log('Response payload:', payload);
        
        if (payload.status === 'success') {
            await fetchCartFromServer();
        } else {
            throw new Error(payload.message || 'Không thể thêm món vào giỏ hàng');
        }
    } catch (error) {
        console.error('Add to cart error:', error);
        alert('Lỗi khi thêm món: ' + error.message);
    }
}

async function updateQuantity(cartItemId, newQuantity) {
    // Không cho phép số lượng < 1
    if (newQuantity < 1) return;

    const formData = new FormData();
    formData.append('item_id', cartItemId);
    formData.append('quantity', newQuantity);

    const response = await fetch(CART_ENDPOINT.UPDATE, { method: 'POST', body: formData });
    const payload = await response.json();
    if (payload.status === 'success') {
        await fetchCartFromServer();
    } else {
        alert(payload.message || 'Không thể cập nhật số lượng');
    }
}

async function updateItemNote(cartItemId, note) {
    const formData = new FormData();
    formData.append('item_id', cartItemId);
    formData.append('note', note);

    try {
        const response = await fetch(CART_ENDPOINT.UPDATE_NOTE, { method: 'POST', body: formData });
        const payload = await response.json();
        if (payload.status !== 'success') {
            console.error('Failed to update note:', payload.message);
        }
    } catch (error) {
        console.error('Error updating note:', error);
    }
}

async function removeFromCart(cartItemId) {
    const formData = new FormData();
    formData.append('item_id', cartItemId);

    const response = await fetch(CART_ENDPOINT.REMOVE, { method: 'POST', body: formData });
    const payload = await response.json();
    if (payload.status === 'success') {
        await fetchCartFromServer();
    } else {
        alert(payload.message || 'Không thể xóa món');
    }
}

async function clearCart() {
    console.log('clearCart function called');
    const confirmed = await showConfirmDialog('Bạn có chắc muốn xóa toàn bộ giỏ hàng?');
    if (!confirmed) return;
    const tableId = window.CUSTOMER_CONTEXT?.tableId;
    if (!tableId) {
        alert('Không xác định được bàn.');
        return;
    }

    try {
        const formData = new FormData();
        formData.append('table_id', tableId);

        const response = await fetch(CART_ENDPOINT.CLEAR, { method: 'POST', body: formData });
        const payload = await response.json();
        if (payload.status === 'success') {
            await fetchCartFromServer();
        } else {
            alert(payload.message || 'Không thể xóa giỏ hàng');
        }
    } catch (error) {
        console.error('Clear cart error:', error);
        alert('Lỗi khi xóa giỏ hàng: ' + error.message);
    }
}

async function placeOrder() {
    console.log('placeOrder function called');
    if (!state.cartItems.length) {
        alert('Giỏ hàng đang trống.');
        return;
    }
    const tableId = window.CUSTOMER_CONTEXT?.tableId;
    if (!tableId) {
        alert('Không xác định được bàn.');
        return;
    }

    // Confirm before placing order
    const confirmed = await showConfirmDialog('Bạn có chắc chắn muốn gửi yêu cầu đặt món?');
    if (!confirmed) return;

    try {
        const formData = new FormData();
        formData.append('table_id', tableId);
        
        // Add notes if any
        const notes = document.getElementById('cartNotes')?.value?.trim();
        if (notes) {
            formData.append('notes', notes);
        }

        const response = await fetch(CART_ENDPOINT.SUBMIT, { method: 'POST', body: formData });
        const payload = await response.json();
        if (payload.status === 'success') {
            // support both old and new response keys (order id is still available if needed)
            const orderId = payload.phieu_dat_hang_id || payload.order_form_id || payload.order_id || null;
            await fetchCartFromServer();

            // Close modal after successful order
            const modal = bootstrap.Modal.getInstance(document.getElementById('cartModal'));
            if (modal) modal.hide();

            // Redirect back to order list for this table (preserve table context)
            if (tableId) {
                window.location.href = '/Quanly/public/customer/customerorderform?table=' + encodeURIComponent(tableId);
            } else {
                // Fallback: go to menu if tableId missing
                window.location.href = '/Quanly/public/customer/menu';
            }
        } else {
            alert(payload.message || 'Không thể đặt món');
        }
    } catch (error) {
        console.error('Place order error:', error);
        alert('Lỗi khi đặt món: ' + error.message);
    }
}

async function fetchCartFromServer() {
    const tableId = window.CUSTOMER_CONTEXT?.tableId;
    if (!tableId) return;

    const url = `${CART_ENDPOINT.GET}?table_id=${tableId}`;
    const response = await fetch(url);
    if (!response.ok) return;

    const payload = await response.json();
    if (payload.status === 'success') {
        state.cartItems = payload.data || [];
        const subtotal = payload.total || 0;
        setTotals(subtotal, payload.total_items || 0);
    }
}

function setTotals(subtotal, totalItems) {
    const settings = window.CUSTOMER_CONTEXT?.restaurant || {};
    const taxRate = Number(settings.tax_rate || 0);
    const serviceRate = Number(settings.service_fee || 0);
    const tax = subtotal * (taxRate / 100);
    const service = subtotal * (serviceRate / 100);
    // Show cart total as the standard price (subtotal) without adding tax/service
    const total = subtotal;

    state.totals = { subtotal, tax, service, total, total_items: totalItems };
    renderCart();
}

function renderCart() {
    updateCartBadges(state.totals.total_items);
    renderCartTable();
    renderCartPage();
    renderTotals();
}

function renderCartPage() {
    const container = document.getElementById('cartItemsContainer');
    const loading = document.getElementById('cart-loading');
    const empty = document.getElementById('cart-empty');
    const content = document.getElementById('cart-content');
    const itemsCount = document.getElementById('itemsCount');
    
    if (!container) return; // Not on cart page
    
    if (loading) loading.style.display = 'none';
    
    if (!state.cartItems.length) {
        if (empty) empty.style.display = 'block';
        if (content) content.style.display = 'none';
        return;
    }
    
    if (empty) empty.style.display = 'none';
    if (content) content.style.display = 'block';
    if (itemsCount) itemsCount.textContent = `${state.cartItems.length} món`;
    
    renderCartPageItems(container);
}

function renderCartPageItems(container) {
    container.innerHTML = state.cartItems.map(item => {
        const quantity = item.SOLUONG || 1;
        const price = item.GIAMON || item.GIA || 0;
        const total = price * quantity;
        const image = resolveImage(item.ANH || '');
        const note = item.GHICHU_MON || '';
        
        return `
        <div class="cart-item">
            <div class="cart-item-content">
                <img src="${image}" alt="${escapeHtml(item.TENMON || '')}" class="cart-item-image" loading="lazy" onerror="this.src='/Quanly/public/img/default-food.jpg'">
                <div class="cart-item-details">
                    <h5>${escapeHtml(item.TENMON || '')}</h5>
                    <div class="cart-item-price">${formatCurrency(price)}</div>
                </div>
                <div class="quantity-controls">
                    <button class="quantity-btn" data-action="decrease" data-id="${item.ID}" ${quantity <= 1 ? 'disabled' : ''}>-</button>
                    <span class="quantity-display">${quantity}</span>
                    <button class="quantity-btn" data-action="increase" data-id="${item.ID}">+</button>
                </div>
                <div class="item-total">${formatCurrency(total)}</div>
                <button class="remove-item-btn" data-action="remove" data-id="${item.ID}">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="cart-item-note">
                <textarea class="item-note-input" data-id="${item.ID}" placeholder="Ghi chú cho món này (ví dụ: ít cay, không hành...)" rows="2">${escapeHtml(note)}</textarea>
            </div>
        </div>
        `;
    }).join('');
    
    // Add event listeners
    container.querySelectorAll('button[data-action]').forEach(button => {
        const id = parseInt(button.dataset.id, 10);
        const action = button.dataset.action;
        button.addEventListener('click', () => {
            if (action === 'increase') updateQuantity(id, parseInt(getItemQuantity(id), 10) + 1);
            if (action === 'decrease') updateQuantity(id, parseInt(getItemQuantity(id), 10) - 1);
            if (action === 'remove') removeFromCart(id);
        });
    });
    
    // Add event listeners for note inputs
    container.querySelectorAll('.item-note-input').forEach(input => {
        const id = parseInt(input.dataset.id, 10);
        input.addEventListener('change', () => {
            updateItemNote(id, input.value);
        });
    });
}

function updateCartBadges(count) {
    const summaryCount = document.getElementById('cartSummaryCount');
    const summaryBadge = document.getElementById('cartSummaryBadge');
    const headerBadge = document.getElementById('headerCartBadge');
    const pageBadge = document.getElementById('cartPageBadge');
    
    if (summaryCount) summaryCount.textContent = count;
    if (summaryBadge) summaryBadge.textContent = count;
    if (headerBadge) headerBadge.textContent = count;
    if (pageBadge) pageBadge.textContent = count;
}

function renderCartTable() {
    const body = document.getElementById('cartItemsBody');
    if (!body) return;

    if (!state.cartItems.length) {
        body.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Giỏ hàng trống</td></tr>';
        return;
    }

    body.innerHTML = state.cartItems.map(item => {
        const quantity = item.SOLUONG || 1;
        const isMinQuantity = quantity <= 1;
        const note = item.GHICHU_MON || '';
        
        return `
        <tr>
            <td>
                <div>${escapeHtml(item.TENMON || '')}</div>
                <div class="mt-1">
                    <textarea class="form-control form-control-sm item-note-input" data-id="${item.ID}" placeholder="Ghi chú..." rows="1">${escapeHtml(note)}</textarea>
                </div>
            </td>
            <td>
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-sm btn-outline-secondary" data-action="decrease" data-id="${item.ID}" ${isMinQuantity ? 'disabled' : ''}>-</button>
                    <span>${quantity}</span>
                    <button class="btn btn-sm btn-outline-secondary" data-action="increase" data-id="${item.ID}">+</button>
                </div>
            </td>
            <td>${formatCurrency(item.GIAMON || item.GIA || 0)}</td>
            <td>${formatCurrency((item.GIAMON || item.GIA || 0) * quantity)}</td>
            <td>
                <button class="btn btn-sm btn-link text-danger" data-action="remove" data-id="${item.ID}">
                    <i class="fas fa-times"></i>
                </button>
            </td>
        </tr>
    `;
    }).join('');

    body.querySelectorAll('button[data-action]').forEach(button => {
        const id = parseInt(button.dataset.id, 10);
        const action = button.dataset.action;
        button.addEventListener('click', () => {
            if (action === 'increase') updateQuantity(id, parseInt(getItemQuantity(id), 10) + 1);
            if (action === 'decrease') updateQuantity(id, parseInt(getItemQuantity(id), 10) - 1);
            if (action === 'remove') removeFromCart(id);
        });
    });
    
    // Add event listeners for note inputs in modal
    body.querySelectorAll('.item-note-input').forEach(input => {
        const id = parseInt(input.dataset.id, 10);
        input.addEventListener('change', () => {
            updateItemNote(id, input.value);
        });
    });
}

function getItemQuantity(itemId) {
    const item = state.cartItems.find(it => it.ID === itemId);
    return item ? item.SOLUONG : 0;
}

function renderTotals() {
    const totals = state.totals;
    const settings = window.CUSTOMER_CONTEXT?.restaurant || {};
    setText('cartSubtotal', formatCurrency(totals.subtotal));
    setText('cartTaxRate', Number(settings.tax_rate || 0));
    setText('cartTax', formatCurrency(totals.tax));
    setText('cartServiceRate', Number(settings.service_fee || 0));
    setText('cartService', formatCurrency(totals.service));
    setText('cartTotal', formatCurrency(totals.total));
}

function formatCurrency(value) {
    return Number(value || 0).toLocaleString('vi-VN') + ' ₫';
}

function resolveImage(path) {
    if (!path) {
        return '/Quanly/public/img/default-food.jpg';
    }
    return path;
}

function getStatusText(status) {
    switch (status) {
        case 'Còn món':
            return 'Còn món';
        case 'Hết món':
            return 'Hết món';
        case 'Ngừng bán':
            return 'Ngừng bán';
        default:
            return 'Không rõ';
    }
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function setText(elementId, value) {
    const el = document.getElementById(elementId);
    if (el) {
        el.textContent = value;
    }
}

async function testAPIConnection() {
    console.log('Testing API connections...');
    
    try {
        // Test menu endpoint
        const menuResponse = await fetch(MENU_ENDPOINT);
        console.log('Menu API status:', menuResponse.status);
        if (menuResponse.ok) {
            const menuData = await menuResponse.json();
            console.log('Menu API response:', menuData);
        }
        
        // Test cart endpoint
        const tableId = window.CUSTOMER_CONTEXT?.tableId;
        if (tableId) {
            const cartResponse = await fetch(`${CART_ENDPOINT.GET}?table_id=${tableId}`);
            console.log('Cart API status:', cartResponse.status);
            if (cartResponse.ok) {
                const cartData = await cartResponse.json();
                console.log('Cart API response:', cartData);
            }
        }
    } catch (error) {
        console.error('API connection test failed:', error);
    }
}

function showToast(message, type = 'success') {
    // Remove existing toasts
    const existingToasts = document.querySelectorAll('.toast-notification');
    existingToasts.forEach(toast => toast.remove());
    
    const toast = document.createElement('div');
    toast.className = `toast-notification alert alert-${type === 'error' ? 'danger' : 'success'}`;
    toast.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        opacity: 0;
        transform: translateY(20px);
        transition: all 0.3s ease;
    `;
    
    const icon = type === 'error' ? 'fas fa-exclamation-circle' : 'fas fa-check-circle';
    toast.innerHTML = `
        <i class="${icon} me-2"></i>${message}
        <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
    `;
    
    document.body.appendChild(toast);
    
    // Animate in
    setTimeout(() => {
        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0)';
    }, 10);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(20px)';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function addDebugButton() {
    const debugBtn = document.createElement('button');
    debugBtn.textContent = 'Test Add to Cart';
    debugBtn.style.cssText = `
        position: fixed;
        top: 100px;
        right: 20px;
        z-index: 9999;
        background: #007bff;
        color: white;
        border: none;
        padding: 10px;
        border-radius: 5px;
        cursor: pointer;
    `;
    
    debugBtn.addEventListener('click', () => {
        console.log('Debug: Testing add to cart');
        console.log('Current state.items:', state.items);
        console.log('CUSTOMER_CONTEXT:', window.CUSTOMER_CONTEXT);
        
        if (state.items.length > 0) {
            const firstItem = state.items[0];
            console.log('Testing with first item:', firstItem);
            addToCart(firstItem);
        } else {
            console.log('No items available for testing');
        }
    });
    
    document.body.appendChild(debugBtn);
}

// Custom confirm dialog using Bootstrap modal
function showConfirmDialog(message) {
    return new Promise((resolve) => {
        // Create modal HTML
        const modalId = 'confirmModal_' + Date.now();
        const modalHTML = `
            <div class="modal fade custom-confirm-modal" id="${modalId}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header border-0">
                            <h5 class="modal-title">localhost cho biết</h5>
                        </div>
                        <div class="modal-body">
                            <p class="mb-0">${message}</p>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                            <button type="button" class="btn btn-primary confirm-ok-btn">OK</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Add modal to body
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        
        const modalElement = document.getElementById(modalId);
        const modal = new bootstrap.Modal(modalElement);
        
        let isResolved = false;
        
        // Handle OK button
        modalElement.querySelector('.confirm-ok-btn').addEventListener('click', () => {
            if (!isResolved) {
                isResolved = true;
                resolve(true);
            }
            modal.hide();
        });
        
        // Handle cancel/close
        modalElement.addEventListener('hidden.bs.modal', () => {
            if (!isResolved) {
                isResolved = true;
                resolve(false);
            }
            setTimeout(() => modalElement.remove(), 300);
        });
        
        // Show modal
        modal.show();
    });
}