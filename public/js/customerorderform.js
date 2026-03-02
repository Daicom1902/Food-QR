// Simple order list for table
const currentTable = new URLSearchParams(window.location.search).get('table') || '';
let currentTableOrders = [];
let checkoutTotalAmount = 0;
let checkoutModalElement = null;
let selectedTableId = null;

console.log('Page loaded, current table:', currentTable);
console.log('URL:', window.location.href);
console.log('Search params:', window.location.search);

document.addEventListener('DOMContentLoaded', function () {
    console.log('DOM loaded, initializing orders list');
    initializeOrdersList();
});

function initializeOrdersList() {
    // Show debug info
    const debugInfo = document.getElementById('debugInfo');
    if (debugInfo) {
        debugInfo.style.display = 'block';
        document.getElementById('debugTable').textContent = currentTable || 'EMPTY';
    }

    // Set table number in header
    const tableNumberElement = document.getElementById('tableNumber');
    if (currentTable) {
        tableNumberElement.textContent = currentTable;
    } else {
        tableNumberElement.textContent = '?';
        tableNumberElement.style.color = '#dc3545';
    }

    loadTableOrders();
}

async function loadTableOrders() {
    const ordersList = document.getElementById('ordersList');
    const emptyState = document.getElementById('emptyState');

    console.log('loadTableOrders called, currentTable:', currentTable);

    // Nếu không có table parameter, hiển thị thông báo lỗi
    if (!currentTable) {
        console.log('No table parameter found');
        showError('Không tìm thấy thông tin bàn. Vui lòng truy cập từ trang menu.');
        return;
    }

    try {
        // Sử dụng API thực tế
        let apiUrl = '/Quanly/public/api/customer/table-orders';
        apiUrl += `?table=${encodeURIComponent(currentTable)}`;

        console.log('API URL:', apiUrl);

        // Update debug info
        const debugApiUrl = document.getElementById('debugApiUrl');
        if (debugApiUrl) debugApiUrl.textContent = apiUrl;

        const response = await fetch(apiUrl);
        console.log('Response status:', response.status);

        // Update debug info
        const debugApiStatus = document.getElementById('debugApiStatus');
        if (debugApiStatus) debugApiStatus.textContent = response.status;

        const data = await response.json();
        console.log('API Response:', data);

        // Update debug info
        const debugOrdersCount = document.getElementById('debugOrdersCount');
        if (debugOrdersCount) {
            debugOrdersCount.textContent = data.orders ? data.orders.length : 'N/A';
        }

        if (data.status === 'success') {
            // Save table ID for checkout
            if (data.table_id) {
                selectedTableId = data.table_id;
            }
            
            if (data.orders && Array.isArray(data.orders) && data.orders.length > 0) {
                console.log('Rendering orders:', data.orders.length);
                renderOrdersList(data.orders);
                ordersList.style.display = 'block';
                emptyState.style.display = 'none';
            } else {
                console.log('No orders found');
                // Check if this is from a payment completion (flag from backend)
                if (data.payment_completed === true) {
                    // Only redirect if explicitly marked as payment completed
                    showPaymentCompletedMessage();
                } else {
                    // Normal empty state - table has no orders yet
                    showEmptyState();
                }
            }
        } else {
            console.log('API returned error:', data.message);
            showError(data.message || 'Không thể tải danh sách phiếu đặt món');
        }
    } catch (error) {
        console.error('Error loading table orders:', error);
        showError('Không thể tải danh sách phiếu đặt món');
    }
}

function renderOrdersList(orders) {
    const ordersList = document.getElementById('ordersList');

    console.log('renderOrdersList called with orders:', orders);

    const ordersHTML = orders.map(order => createSimpleOrderCard(order)).join('');
    console.log('Generated HTML length:', ordersHTML.length);

    ordersList.innerHTML = ordersHTML;
    console.log('Orders list updated');
    
    // Save current orders
    currentTableOrders = orders;
}

function createSimpleOrderCard(order) {
    const orderTime = new Date(order.created_at).toLocaleString('vi-VN');
    const items = order.items || [];

    // Get status from order (from database TRANGTHAI field)
    const status = order.status || 'Chờ xác nhận';

    // Determine status class for styling
    let statusClass = 'status-pending';
    if (status === 'Đang xử lý') {
        statusClass = 'status-processing';
    } else if (status === 'Hoàn thành') {
        statusClass = 'status-completed';
    }

    // Check if order is editable (only "Chờ xác nhận" status)
    const isEditable = (status === 'Chờ xác nhận');

    const itemsHTML = items.map((item, index) => {
        const itemId = item.id || index;
        const price = item.price || 0;
        const total = price * item.quantity;
        const note = item.note || '';

        return `
        <div class="order-item" data-item-id="${itemId}">
            <div class="item-row">
                <div class="item-name-section">
                    <span class="item-name">${escapeHtml(item.name)}</span>
                    <span class="item-price">${formatCurrency(price)}</span>
                </div>
                ${isEditable ? `
                <div class="item-controls">
                    <div class="item-quantity-controls">
                        <button class="btn-qty-minus" onclick="updateItemQuantity(${order.id}, ${itemId}, ${item.quantity}, -1)">
                            -
                        </button>
                        <span class="item-quantity">x${item.quantity}</span>
                        <button class="btn-qty-plus" onclick="updateItemQuantity(${order.id}, ${itemId}, ${item.quantity}, 1)">
                            +
                        </button>
                    </div>
                    <span class="item-total">${formatCurrency(total)}</span>
                    <button class="btn-remove-item" onclick="removeOrderItem(${order.id}, ${itemId})">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                ` : `
                <div class="item-controls-readonly">
                    <span class="item-quantity">x${item.quantity}</span>
                    <span class="item-total">${formatCurrency(total)}</span>
                </div>
                `}
            </div>
            ${note ? `<div class="item-note"><i class="fas fa-sticky-note"></i> ${escapeHtml(note)}</div>` : ''}
        </div>
    `;
    }).join('');

    return `
        <div class="simple-order-card ${isEditable ? 'editable-order' : 'readonly-order'}" data-order-id="${order.id}">
            <div class="order-header">
                <div class="order-info">
                    <h4>
                        <i class="fas fa-receipt"></i>
                        Phiếu #${order.order_code}
                    </h4>
                    <div class="order-time">
                        <i class="fas fa-clock"></i>
                        ${orderTime}
                    </div>
                </div>
                <div class="order-header-actions">
                    <div class="status-badge ${statusClass}">
                        <i class="fas fa-circle"></i>
                        ${status}
                    </div>
                    ${isEditable ? `
                    <button class="btn-cancel-order" onclick="confirmCancelOrder(${order.id})">
                        <i class="fas fa-times-circle"></i> Hủy phiếu
                    </button>
                    ` : ''}
                </div>
            </div>
            <div class="order-items">
                <h5 class="items-title">
                    <i class="fas fa-utensils"></i>
                    Danh sách món đã đặt:
                </h5>
                <div class="items-list">
                    ${itemsHTML}
                </div>
            </div>
        </div>
    `;
}

// ===== ORDER MANAGEMENT FUNCTIONS =====

// Confirm cancel order
function confirmCancelOrder(orderId) {
    if (confirm('Bạn có chắc chắn muốn hủy phiếu đặt món này?')) {
        cancelOrder(orderId);
    }
}

// Cancel order - reload after success
async function cancelOrder(orderId) {
    try {
        const response = await fetch(`/Quanly/public/api/customer/order-form/${orderId}/cancel`, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' }
        });

        const data = await response.json();

        if (data.status === 'success') {
            // Add fadeout effect to the order card
            const orderCard = document.querySelector(`[data-order-id="${orderId}"]`);
            if (orderCard) {
                orderCard.style.transition = 'opacity 0.3s ease';
                orderCard.style.opacity = '0';
                setTimeout(() => {
                    loadTableOrders(); // Reload list after animation
                }, 300);
            } else {
                loadTableOrders();
            }
        } else {
            alert('Lỗi: ' + (data.message || 'Không thể hủy phiếu'));
        }
    } catch (error) {
        console.error('Error canceling order:', error);
        alert('Không thể hủy phiếu. Vui lòng thử lại.');
    }
}

// Remove item - NO CONFIRM, auto reload
async function removeOrderItem(orderId, itemId) {
    try {
        const response = await fetch(`/Quanly/public/api/customer/order-form/${orderId}/items/${itemId}`, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' }
        });

        const data = await response.json();

        if (data.status === 'success') {
            // Add fadeout effect to the item
            const itemElement = document.querySelector(`[data-item-id="${itemId}"]`);
            if (itemElement) {
                itemElement.style.transition = 'opacity 0.3s ease';
                itemElement.style.opacity = '0';
                setTimeout(() => {
                    loadTableOrders(); // Reload list after animation
                }, 300);
            } else {
                loadTableOrders();
            }
        } else {
            alert('Lỗi: ' + (data.message || 'Không thể xóa món'));
        }
    } catch (error) {
        console.error('Error removing item:', error);
        alert('Không thể xóa món. Vui lòng thử lại.');
    }
}

// Update quantity - auto reload
async function updateItemQuantity(orderId, itemId, currentQty, delta) {
    const newQuantity = currentQty + delta;

    if (newQuantity < 0) return;

    if (newQuantity === 0) {
        removeOrderItem(orderId, itemId);
        return;
    }

    try {
        const response = await fetch(`/Quanly/public/api/customer/order-form/${orderId}/items/${itemId}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ quantity: newQuantity })
        });

        const data = await response.json();

        if (data.status === 'success') {
            loadTableOrders(); // Reload list
        } else {
            alert('Lỗi: ' + (data.message || 'Không thể cập nhật số lượng'));
        }
    } catch (error) {
        console.error('Error updating quantity:', error);
        alert('Không thể cập nhật số lượng. Vui lòng thử lại.');
    }
}

function showEmptyState() {
    console.log('showEmptyState called');
    const ordersList = document.getElementById('ordersList');
    const emptyState = document.getElementById('emptyState');

    if (ordersList && emptyState) {
        ordersList.style.display = 'none';
        emptyState.style.display = 'block';
        console.log('Empty state shown');
    } else {
        console.error('Could not find ordersList or emptyState elements');
    }
}

function showPaymentCompletedMessage() {
    console.log('showPaymentCompletedMessage called - table has been paid');
    // Redirect to payment completed page immediately
    window.location.href = '/Quanly/public/customer/payment-completed';
}

function showError(message) {
    console.log('showError called with message:', message);
    const ordersList = document.getElementById('ordersList');

    if (ordersList) {
        ordersList.innerHTML = `
            <div class="error-state">
                <div class="error-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <p>${message}</p>
            </div>`;
        console.log('Error message displayed');
    } else {
        console.error('Could not find ordersList element');
        alert('Lỗi: ' + message);
    }
}

// ===== CHECKOUT FUNCTIONS =====

function initializeCheckoutModal() {
    const checkoutButton = document.getElementById('checkoutTableButton');
    if (checkoutButton) {
        checkoutButton.addEventListener('click', openCheckoutModal);
    }

    const checkoutForm = document.getElementById('checkoutForm');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', submitCheckoutForm);
    }

    const amountInput = document.getElementById('checkoutAmountInput');
    if (amountInput) {
        amountInput.addEventListener('input', updateCheckoutChangeDisplay);
    }

    const paymentMethodSelect = document.getElementById('checkoutPaymentMethod');
    if (paymentMethodSelect) {
        paymentMethodSelect.addEventListener('change', handlePaymentMethodChange);
    }

    checkoutModalElement = document.getElementById('checkoutModal');
}

function updateCheckoutButtonState(orders) {
    const button = document.getElementById('checkoutTableButton');
    if (!button) return;
    
    // Calculate total from all orders
    checkoutTotalAmount = orders.reduce((sum, order) => sum + (parseFloat(order.total_amount) || 0), 0);
    
    // Disable button if no orders or total is 0
    button.disabled = orders.length === 0 || checkoutTotalAmount === 0;
}

function openCheckoutModal() {
    if (currentTableOrders.length === 0) {
        alert('Chưa có phiếu đặt món để thanh toán');
        return;
    }

    const totalEl = document.getElementById('checkoutModalTotal');
    if (totalEl) {
        totalEl.textContent = formatCurrency(checkoutTotalAmount);
    }

    const amountInput = document.getElementById('checkoutAmountInput');
    if (amountInput) {
        amountInput.value = checkoutTotalAmount || 0;
    }

    updateCheckoutChangeDisplay();
    if (checkoutModalElement) {
        checkoutModalElement.classList.remove('d-none');
    }
}

function closeCheckoutModal() {
    if (checkoutModalElement) {
        checkoutModalElement.classList.add('d-none');
    }
    const form = document.getElementById('checkoutForm');
    if (form) {
        form.reset();
    }
    updateCheckoutChangeDisplay();
}

function updateCheckoutChangeDisplay() {
    const changeEl = document.getElementById('checkoutChangeText');
    const amountInput = document.getElementById('checkoutAmountInput');
    if (!changeEl) return;
    const paid = parseFloat(amountInput?.value || 0);
    const change = Math.max(0, paid - checkoutTotalAmount);
    changeEl.textContent = formatCurrency(change);
}

function handlePaymentMethodChange() {
    const paymentMethod = document.getElementById('checkoutPaymentMethod')?.value;
    const amountDiv = document.getElementById('checkoutAmountDiv');
    const changeDiv = document.getElementById('checkoutChangeDiv');
    const amountInput = document.getElementById('checkoutAmountInput');

    if (paymentMethod === 'momo' || paymentMethod === 'VietQR') {
        // Hide amount input and change for MoMo and VietQR
        if (amountDiv) amountDiv.classList.add('d-none');
        if (changeDiv) changeDiv.classList.add('d-none');
        if (amountInput) amountInput.removeAttribute('required');
    } else {
        // Show for other payment methods
        if (amountDiv) amountDiv.classList.remove('d-none');
        if (changeDiv) changeDiv.classList.remove('d-none');
        if (amountInput) amountInput.setAttribute('required', 'required');
    }
}

async function submitCheckoutForm(event) {
    event.preventDefault();

    if (currentTableOrders.length === 0) {
        alert('Không có phiếu đặt món để thanh toán');
        return;
    }

    const paymentMethod = (document.getElementById('checkoutPaymentMethod')?.value || '').trim();
    let amountPaid = parseFloat(document.getElementById('checkoutAmountInput')?.value || 0);
    const note = (document.getElementById('checkoutNote')?.value || '').trim();

    if (!paymentMethod) {
        alert('Vui lòng chọn phương thức thanh toán');
        return;
    }

    // For MoMo and VietQR, use exact total amount
    if (paymentMethod === 'momo' || paymentMethod === 'VietQR') {
        amountPaid = checkoutTotalAmount;
    } else {
        // For cash and bank transfer, validate amount
        if (isNaN(amountPaid) || amountPaid < checkoutTotalAmount) {
            alert('Số tiền phải lớn hơn hoặc bằng tổng cần thanh toán');
            return;
        }
    }

    // Get table ID from the first order (all orders should have same table)
    const tableId = currentTableOrders[0]?.table_id || selectedTableId;
    if (!tableId) {
        alert('Không xác định được bàn để thanh toán');
        return;
    }

    try {
        const response = await fetch(`/Quanly/public/api/tables/${tableId}/checkout`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                payment_method: paymentMethod,
                amount_paid: amountPaid,
                note
            })
        });

        const data = await response.json();

        if (data.status === 'success') {
            // If MoMo, redirect to payment URL
            if (data.data && data.data.momo_pay_url) {
                window.location.href = data.data.momo_pay_url;
                return;
            }

            // If VietQR, show QR code
            if (data.data && data.data.vietqr_url) {
                showVietQRModal(data.data);
                return;
            }

            // Show thank you modal and redirect
            closeCheckoutModal();
            showThankYouModal();
        } else {
            alert('Lỗi: ' + (data.message || 'Không thể thanh toán'));
        }
    } catch (error) {
        console.error('Error during checkout:', error);
        alert('Không thể thanh toán. Vui lòng thử lại.');
    }
}

// VietQR Modal Functions
function showVietQRModal(qrData) {
    // Close checkout modal first
    closeCheckoutModal();
    
    // Create VietQR modal
    const modalHtml = `
        <div id="vietqrModal" class="vietqr-modal">
            <div class="vietqr-modal-dialog">
                <div class="vietqr-modal-header">
                    <h5>Quét mã QR để thanh toán</h5>
                    <button type="button" class="btn-close" onclick="closeVietQRModal()">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="vietqr-modal-body">
                    <div class="qr-container">
                        <img src="${qrData.vietqr_url}" alt="VietQR Code" class="qr-image" />
                    </div>
                    <div class="payment-info">
                        <div class="info-row">
                            <span class="label">Ngân hàng:</span>
                            <span class="value">${qrData.bank_id} Bank</span>
                        </div>
                        <div class="info-row">
                            <span class="label">Số tài khoản:</span>
                            <span class="value">${qrData.account_no}</span>
                        </div>
                        <div class="info-row">
                            <span class="label">Chủ tài khoản:</span>
                            <span class="value">Đào Khả Đại</span>
                        </div>
                        <div class="info-row highlight">
                            <span class="label">Số tiền:</span>
                            <span class="value">${formatCurrency(qrData.amount)}</span>
                        </div>
                        <div class="info-row">
                            <span class="label">Nội dung:</span>
                            <span class="value">${qrData.description}</span>
                        </div>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Vui lòng quét mã QR bằng app ngân hàng của bạn để thanh toán. 
                        Sau khi chuyển khoản thành công, vui lòng thông báo cho nhân viên để xác nhận.
                    </div>
                </div>
                <div class="vietqr-modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeVietQRModal()">Đóng</button>
                    <button type="button" class="btn btn-success" onclick="confirmVietQRPayment(${qrData.amount})">Đã thanh toán</button>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHtml);
}

function closeVietQRModal() {
    const modal = document.getElementById('vietqrModal');
    if (modal) {
        modal.remove();
    }
}

async function confirmVietQRPayment(amount) {
    if (!confirm('Bạn đã hoàn tất chuyển khoản?')) {
        return;
    }
    
    // Get table ID
    const tableId = currentTableOrders[0]?.table_id || selectedTableId;
    if (!tableId) {
        alert('Không xác định được bàn để thanh toán');
        return;
    }
    
    try {
        // Mark payment as completed (manual confirmation)
        const response = await fetch(`/Quanly/public/api/tables/${tableId}/checkout`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                payment_method: 'VietQR',
                amount_paid: amount,
                note: 'Đã xác nhận thanh toán VietQR',
                confirmed: true
            })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            closeVietQRModal();
            showThankYouModal();
        } else {
            alert('Lỗi: ' + (data.message || 'Không thể xác nhận thanh toán'));
        }
    } catch (error) {
        console.error('Error confirming payment:', error);
        alert('Không thể xác nhận thanh toán. Vui lòng thử lại.');
    }
}

// Thank You Modal Functions
function showThankYouModal() {
    const modal = document.getElementById('thankYouModal');
    if (modal) {
        modal.classList.remove('d-none');
        
        // Redirect to menu after 4 seconds
        setTimeout(() => {
            window.location.href = '/Quanly/public/customer/menu';
        }, 4000);
    }
}

// Helper functions
function formatCurrency(value) {
    return Number(value || 0).toLocaleString('vi-VN') + ' ₫';
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text || '').replace(/[&<>"']/g, m => map[m]);
}
