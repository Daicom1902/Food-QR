const ORDER_STATUSES = [
    'Chờ xác nhận',
    'Đang xử lý',
    'Hoàn thành'
];

let selectedOrderId = null;
let selectedTableId = null;
let selectedTableNumber = null;
let orderSummaries = [];
let currentTableOrders = [];
let checkoutTotalAmount = 0;
let checkoutModalElement = null;

const getElement = (id) => document.getElementById(id);

function initOrderManagementPage() {
    if (!window.location.pathname.includes('/admin/orders')) {
        return;
    }

    document.addEventListener('click', handleOrderStatusChange);
    document.addEventListener('click', handlePrintOrder);
    const checkoutButton = getElement('checkoutTableButton');
    if (checkoutButton) {
        checkoutButton.addEventListener('click', openCheckoutModal);
    }

    const checkoutForm = getElement('checkoutForm');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', submitCheckoutForm);
    }

    const amountInput = getElement('checkoutAmountInput');
    if (amountInput) {
        amountInput.addEventListener('input', updateCheckoutChangeDisplay);
    }
    
    const paymentMethodSelect = getElement('checkoutPaymentMethod');
    if (paymentMethodSelect) {
        paymentMethodSelect.addEventListener('change', handlePaymentMethodChange);
    }
    
    checkoutModalElement = getElement('checkoutModal');
    loadOrderSummaries();
}

// Lọc đơn hàng theo trạng thái thanh toán (giống như bên quản lý bàn)
function filterByPaymentStatus() {
    const status = document.getElementById('paymentStatusFilter').value;
    const container = getElement('orderSummariesList');
    if (!container) return;
    
    const cards = container.querySelectorAll('[data-payment-status]');
    
    cards.forEach(card => {
        const cardStatus = card.dataset.paymentStatus;
        if (status === '' || cardStatus === status) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}

document.addEventListener('DOMContentLoaded', initOrderManagementPage);

async function loadOrderSummaries(options = { keepSelection: true }) {
    const endpoint = `${API_BASE_URL}orders/summaries`;
    const keepSelection = options.keepSelection;

    showLoader();
    try {
        const response = await fetch(endpoint);
        const payload = await response.json();

        if (payload.status !== 'success') {
            throw new Error(payload.message || 'Không thể tải danh sách đơn hàng');
        }

        orderSummaries = payload.data || [];
        renderOrderSummaryList(orderSummaries);
        toggleOrderSummariesEmptyState(orderSummaries.length === 0, 'Chưa có đơn hàng nào.');

        if (orderSummaries.length === 0) {
            selectedOrderId = null;
            selectedTableId = null;
            selectedTableNumber = null;
            updateSelectedTableLabel(null, null);
            showOrdersEmptyState(true, 'Chưa có đơn hàng nào.');
            clearOrdersContent();
            updateCheckoutButtonState([]);
            return;
        }

        // Determine which order to select
        let nextOrderId = null;
        if (keepSelection && selectedOrderId) {
            // Check if previously selected order still exists
            const hasCurrentOrder = orderSummaries.some(summary => summary.order_id === selectedOrderId);
            nextOrderId = hasCurrentOrder ? selectedOrderId : orderSummaries[0].order_id;
        } else {
            // No selection preference, select first order
            nextOrderId = orderSummaries[0].order_id;
        }
        
        selectOrderSummary(nextOrderId, { suppressRender: false });
    } catch (error) {
        console.error('Lỗi khi tải đơn hàng:', error);
        showToast(error.message || 'Không thể tải đơn hàng', 'error');
    } finally {
        hideLoader();
    }
}

function refreshOrderSummaries() {
    loadOrderSummaries({ keepSelection: true });
}

function renderOrderSummaryList(summaries) {
    const container = getElement('orderSummariesList');
    if (!container) return;

    container.innerHTML = summaries.map(summary => createOrderSummaryCard(summary)).join('');

    container.querySelectorAll('[data-order-id]').forEach(card => {
        card.addEventListener('click', () => selectOrderSummary(parseInt(card.dataset.orderId)));
    });
}

function createOrderSummaryCard(summary) {
    const orderCode = escapeHtml(summary?.order_code ?? `#${summary?.order_id ?? '?'}`);
    const tableNumber = escapeHtml(summary?.table_number ?? '?');
    const paymentStatus = summary?.payment_status ?? 'Chưa thanh toán';
    const summaryStatus = summary?.summary_status ?? paymentStatus;
    const isPaid = paymentStatus === 'Đã thanh toán';
    const badgeClass = isPaid ? 'bg-success' : getOrderBadgeClass(summaryStatus);
    const cardClass = isPaid ? 'table-card table-card-paid' : 'table-card';
    const total = formatCurrency(parseFloat(summary?.total_amount) || 0);
    const orderCount = summary?.order_count ?? 0;
    const lastUpdated = formatDate(summary?.last_updated);
    const tableStatus = escapeHtml(summary?.table_status ?? 'Không xác định');

    return `
        <button type="button" class="${cardClass}" data-order-id="${summary?.order_id ?? ''}" data-table-id="${summary?.table_id ?? ''}" data-payment-status="${paymentStatus}">
            <div class="table-card-header">
                <div class="table-card-number">Bàn ${tableNumber} - ${orderCode}</div>
                <span class="badge ${badgeClass}">${escapeHtml(paymentStatus)}</span>
            </div>
            <p class="table-card-meta mb-1">
                <span>Tình trạng bàn: ${tableStatus}</span><br>
                Tổng: ${total}</span>
            </p>
            <p class="table-card-meta small text-muted mb-0">Cập nhật: ${lastUpdated}</p>
        </button>
    `;
}

function selectOrderSummary(orderId, options = {}) {
    if (!orderId) {
        return;
    }

    const summary = orderSummaries.find(item => item.order_id === orderId);
    if (!summary) {
        return;
    }

    selectedOrderId = orderId;
    selectedTableId = summary.table_id;
    selectedTableNumber = summary.table_number;
    highlightSelectedOrderCard(orderId);
    updateSelectedTableLabel(summary.order_code || `#${orderId}`, summary.table_number);

    if (!options.suppressRender) {
        loadTableOrders(summary.table_number);
    }
}

function highlightSelectedOrderCard(orderId) {
    const cards = document.querySelectorAll('.table-card');
    cards.forEach(card => {
        card.classList.toggle('table-card-selected', parseInt(card.dataset.orderId) === orderId);
    });
}

function updateSelectedTableLabel(orderCode, tableNumber) {
    const label = getElement('selectedTableLabel');
    if (!label) return;
    if (orderCode) {
        label.textContent = `${orderCode} (Bàn ${tableNumber || '?'})`;
    } else {
        label.textContent = 'Chưa có đơn hàng';
    }
}

function toggleOrderSummariesEmptyState(show, message = 'Chưa có đơn hàng nào.') {
    const emptyState = getElement('orderSummariesEmptyState');
    if (!emptyState) return;

    if (message) {
        const messageElement = emptyState.querySelector('p');
        if (messageElement) {
            messageElement.textContent = message;
        }
    }

    emptyState.classList.toggle('d-none', !show);
}

function isOrderPaidStatus(status) {
    if (!status) return false;
    return status.toLowerCase().trim() === 'đã thanh toán';
}

function updateSelectedTableOrdersStatusIndicator(orders = currentTableOrders) {
    const statusTextEl = getElement('selectedTableOrdersStatusText');
    if (!statusTextEl) return;
    let displayText = 'Chưa có đơn hàng';
    if (Array.isArray(orders) && orders.length > 0) {
        const allPaid = orders.every(order => isOrderPaidStatus(getOrderStatusValue(order)));
        displayText = allPaid ? 'Đã thanh toán' : 'Chưa thanh toán';
    }
    statusTextEl.textContent = displayText;
}

function updateSelectedTableTotalAmount(orders = currentTableOrders) {
    const totalEl = getElement('selectedTableTotalAmount');
    if (!totalEl) return;
    const total = orders.reduce((sum, order) => sum + (parseFloat(order.total_amount) || 0), 0);
    totalEl.textContent = formatCurrency(total);
}

async function loadTableOrders(tableNumber) {
    if (!tableNumber) {
        return;
    }

    const url = `${API_BASE_URL}customer/table-orders?table=${encodeURIComponent(tableNumber)}`;

    showLoader();
    try {
        const response = await fetch(url);
        const payload = await response.json();

        if (payload.status !== 'success') {
            throw new Error(payload.message || 'Không thể tải phiếu đặt món');
        }

        const orders = payload.orders || [];
        selectedTableId = payload.table_id ?? selectedTableId;
        selectedTableNumber = payload.table_number ?? tableNumber;
        renderTableOrders(orders);
        showOrdersEmptyState(orders.length === 0, orders.length === 0 ? 'Bàn chưa có phiếu đặt món nào.' : '');
    } catch (error) {
        console.error('Lỗi khi tải phiếu đặt món:', error);
        showToast(error.message || 'Không thể tải phiếu đặt món', 'error');
    } finally {
        hideLoader();
    }
}

function renderTableOrders(orders) {
    const container = getElement('tableOrdersContent');
    if (!container) return;

    currentTableOrders = orders;
    updateCheckoutButtonState(orders);

    container.innerHTML = orders.map(order => createOrderCard(order)).join('') || '';
    updateSelectedTableOrdersStatusIndicator(orders);
    updateSelectedTableTotalAmount(orders);
}

function clearOrdersContent() {
    const container = getElement('tableOrdersContent');
    if (container) {
        container.innerHTML = '';
    }
    updateSelectedTableOrdersStatusIndicator([]);
    updateSelectedTableTotalAmount([]);
}

function showOrdersEmptyState(show, message = 'Chưa có phiếu đặt món nào.') {
    const emptyState = getElement('ordersEmptyState');
    if (!emptyState) return;

    if (message) {
        const messageElement = emptyState.querySelector('p');
        if (messageElement) {
            messageElement.textContent = message;
        }
    }

    emptyState.classList.toggle('d-none', !show);
}

function createOrderCard(order) {
    const status = getOrderStatusValue(order) || 'Chờ xác nhận';
    const total = formatCurrency(parseFloat(order.total_amount) || 0);
    const badgeClass = getOrderBadgeClass(status);
    const statusOptions = buildStatusOptions(status);
    const itemsHtml = (order.items || []).map(item => createOrderItemHtml(item)).join('') || '<p class="text-muted small mb-0">Không có món nào.</p>';

    return `
        <article class="order-card" data-order-id="${order.id}">
            <div class="order-card-header">
                <div class="order-card-title">
                    <strong>Phiếu ${escapeHtml(order.order_code)}</strong>
                    <span class="text-muted small">${formatDate(order.created_at)}</span>
                </div>
                <span class="order-status-badge badge ${badgeClass}">${escapeHtml(status)}</span>
            </div>
            <div class="order-card-meta">
                <div><i class="fas fa-clock"></i> Tạo: ${formatDate(order.created_at)}</div>
                <div><i class="fas fa-history"></i> Cập nhật: ${formatDate(order.updated_at)}</div>
                <div><i class="fas fa-money-bill"></i> ${total}</div>
            </div>
            <div class="order-status-controls">
                <label class="form-label mb-1 small">Thao tác</label>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm flex-grow-1 order-status-btn" 
                        data-order-id="${order.id}" 
                        data-current-status="${escapeHtml(status)}"
                        ${status === 'Hoàn thành' ? 'disabled' : ''}>
                        <i class="fas fa-arrow-right me-1"></i>${escapeHtml(status)}
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary order-print-btn" 
                        data-order-id="${order.id}"
                        data-order-code="${escapeHtml(order.order_code)}"
                        ${(status === 'Đang xử lý' || status === 'Hoàn thành') ? '' : 'disabled'}
                        title="${(status === 'Đang xử lý' || status === 'Hoàn thành') ? 'In phiếu' : 'Chỉ in khi đang xử lý hoặc hoàn thành'}">
                        <i class="fas fa-print"></i>
                    </button>
                </div>
            </div>
            <div class="order-items">
                <h6 class="order-items-title">Danh sách món</h6>
                ${itemsHtml}
            </div>
        </article>
    `;
}

function createOrderItemHtml(item) {
    const name = escapeHtml(item.name);
    const qty = Number(item.quantity) || 0;
    const price = Number(item.price) || 0;
    const subtotal = formatCurrency(qty * price);
    const note = item.note ? `<div class="item-note text-muted small">${escapeHtml(item.note)}</div>` : '';

    return `
        <div class="order-item">
            <div>
                <strong>${name}</strong>
                <div class="text-muted small">
                    x${qty} • ${formatCurrency(price)}
                    ${note}
                </div>
            </div>
            <div class="item-total">${subtotal}</div>
        </div>
    `;
}

function buildStatusOptions(currentStatus) {
    const currentIndex = ORDER_STATUSES.indexOf(currentStatus);
    const statusesToShow = currentIndex >= 0 ? ORDER_STATUSES.slice(currentIndex) : ORDER_STATUSES;

    return statusesToShow
        .map(value => `<option value="${escapeHtml(value)}" ${value === currentStatus ? 'selected' : ''}>${escapeHtml(value)}</option>`)
        .join('');
}

function handleOrderStatusChange(event) {
    const button = event.target.closest('.order-status-btn');
    if (!button) return;

    const orderId = button.dataset.orderId;
    const currentStatus = button.dataset.currentStatus || '';
    const nextStatus = getNextOrderStatus(currentStatus);

    if (!orderId || !nextStatus) {
        return;
    }

    updateOrderFormStatus(orderId, nextStatus, button, currentStatus);
}

function getNextOrderStatus(currentStatus) {
    const currentIndex = ORDER_STATUSES.indexOf(currentStatus);
    if (currentIndex === -1) return ORDER_STATUSES[0];
    if (currentIndex >= ORDER_STATUSES.length - 1) return null;
    return ORDER_STATUSES[currentIndex + 1];
}

async function updateOrderFormStatus(orderId, status, button, previousStatus) {
    const url = `${API_BASE_URL}customer/order-form/${orderId}/status`;
    button.disabled = true;
    showLoader();
    try {
        const response = await fetch(url, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status })
        });
        const payload = await response.json();

        if (payload.status !== 'success') {
            throw new Error(payload.message || 'Không thể cập nhật trạng thái');
        }

        button.dataset.currentStatus = status;
        button.innerHTML = `<i class="fas fa-arrow-right me-1"></i>${escapeHtml(status)}`;
        if (status === 'Hoàn thành') {
            button.disabled = true;
        }
        updateOrderCardStatus(orderId, status);
        const orderIndex = currentTableOrders.findIndex(order => `${order.id}` === `${orderId}`);
        if (orderIndex >= 0) {
            currentTableOrders[orderIndex].status = status;
            currentTableOrders[orderIndex].TRANGTHAI = status;
            currentTableOrders[orderIndex].trangthai = status;
        }
        updateSelectedTableOrdersStatusIndicator();
        showToast(payload.message || 'Đã cập nhật trạng thái', 'success');
    } catch (error) {
        console.error('Lỗi khi cập nhật trạng thái:', error);
        showToast(error.message || 'Không thể cập nhật trạng thái', 'error');
        button.dataset.currentStatus = previousStatus;
        button.innerHTML = `<i class="fas fa-arrow-right me-1"></i>${escapeHtml(previousStatus)}`;
    } finally {
        hideLoader();
        if (button.dataset.currentStatus !== 'Hoàn thành') {
            button.disabled = false;
        }
    }
}

function updateOrderCardStatus(orderId, status) {
    const card = document.querySelector(`.order-card[data-order-id="${orderId}"]`);
    if (!card) return;

    const badge = card.querySelector('.order-status-badge');
    if (badge) {
        badge.textContent = status;
        badge.className = `order-status-badge badge ${getOrderBadgeClass(status)}`;
    }

    // Update print button state based on new status
    const printButton = card.querySelector('.order-print-btn');
    if (printButton) {
        if (status === 'Đang xử lý' || status === 'Hoàn thành') {
            printButton.disabled = false;
            printButton.title = 'In phiếu';
        } else {
            printButton.disabled = true;
            printButton.title = 'Chỉ in khi đang xử lý hoặc hoàn thành';
        }
    }
}

function handlePrintOrder(event) {
    const button = event.target.closest('.order-print-btn');
    if (!button) return;

    const orderId = button.dataset.orderId;
    const orderCode = button.dataset.orderCode;

    if (!orderId) return;

    const order = currentTableOrders.find(o => `${o.id}` === `${orderId}`);
    if (!order) {
        showToast('Không tìm thấy thông tin phiếu', 'error');
        return;
    }

    const status = getOrderStatusValue(order);
    if (status !== 'Đang xử lý' && status !== 'Hoàn thành') {
        showToast('Chỉ có thể in phiếu khi trạng thái "Đang xử lý" hoặc "Hoàn thành"', 'warning');
        return;
    }

    printOrderForm(order);
}

function printOrderForm(order) {
    const status = getOrderStatusValue(order) || 'Chờ xác nhận';
    const total = parseFloat(order.total_amount) || 0;
    const orderCode = escapeHtml(order.order_code);
    const tableNumber = selectedTableNumber || 'N/A';
    const createdAt = formatDate(order.created_at);
    const updatedAt = formatDate(order.updated_at);

    let itemsHtml = '';
    let subtotal = 0;
    if (order.items && order.items.length > 0) {
        order.items.forEach((item, index) => {
            const qty = Number(item.quantity) || 0;
            const price = Number(item.price) || 0;
            const itemTotal = qty * price;
            subtotal += itemTotal;
            const note = item.note ? `<div style="font-size: 11px; color: #666; margin-top: 2px; font-style: italic;">Ghi chú: ${escapeHtml(item.note)}</div>` : '';
            itemsHtml += `
                <tr>
                    <td style="padding: 8px 4px; border-bottom: 1px dashed #ddd;">${index + 1}</td>
                    <td style="padding: 8px 4px; border-bottom: 1px dashed #ddd;">
                        ${escapeHtml(item.name)}
                        ${note}
                    </td>
                    <td style="padding: 8px 4px; border-bottom: 1px dashed #ddd; text-align: center;">${qty}</td>
                    <td style="padding: 8px 4px; border-bottom: 1px dashed #ddd; text-align: right;">${formatCurrency(price)}</td>
                    <td style="padding: 8px 4px; border-bottom: 1px dashed #ddd; text-align: right; font-weight: 600;">${formatCurrency(itemTotal)}</td>
                </tr>
            `;
        });
    }

    const printWindow = window.open('', '_blank', 'width=800,height=600');
    if (!printWindow) {
        showToast('Vui lòng cho phép popup để in phiếu', 'error');
        return;
    }

    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>In Phiếu ${orderCode}</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    padding: 20px;
                    background: #fff;
                }
                .print-container {
                    max-width: 800px;
                    margin: 0 auto;
                    background: #fff;
                }
                .print-header {
                    text-align: center;
                    border-bottom: 3px double #333;
                    padding-bottom: 15px;
                    margin-bottom: 20px;
                }
                .print-header h1 {
                    font-size: 28px;
                    color: #0d6efd;
                    margin-bottom: 5px;
                }
                .print-header p {
                    font-size: 14px;
                    color: #666;
                }
                .order-info {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 15px;
                    margin-bottom: 20px;
                    padding: 15px;
                    background: #f8f9fa;
                    border-radius: 8px;
                }
                .info-item {
                    font-size: 14px;
                }
                .info-item strong {
                    color: #333;
                    display: inline-block;
                    min-width: 100px;
                }
                .status-badge {
                    display: inline-block;
                    padding: 4px 12px;
                    border-radius: 4px;
                    font-size: 13px;
                    font-weight: 600;
                }
                .status-pending { background: #fff3cd; color: #856404; }
                .status-processing { background: #cff4fc; color: #055160; }
                .status-completed { background: #d1e7dd; color: #0f5132; }
                .items-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 20px;
                }
                .items-table thead {
                    background: #e9ecef;
                }
                .items-table th {
                    padding: 10px 4px;
                    text-align: left;
                    font-size: 13px;
                    font-weight: 600;
                    border-bottom: 2px solid #dee2e6;
                }
                .items-table th:nth-child(1) { width: 40px; text-align: center; }
                .items-table th:nth-child(3) { text-align: center; width: 80px; }
                .items-table th:nth-child(4), .items-table th:nth-child(5) { text-align: right; width: 120px; }
                .items-table tbody td {
                    font-size: 13px;
                }
                .total-section {
                    border-top: 2px solid #333;
                    padding-top: 15px;
                    text-align: right;
                }
                .total-row {
                    display: flex;
                    justify-content: flex-end;
                    align-items: center;
                    gap: 20px;
                    margin-bottom: 8px;
                    font-size: 14px;
                }
                .total-row.grand-total {
                    font-size: 18px;
                    font-weight: 700;
                    color: #0d6efd;
                    margin-top: 10px;
                    padding-top: 10px;
                    border-top: 1px dashed #999;
                }
                .print-footer {
                    margin-top: 40px;
                    padding-top: 20px;
                    border-top: 1px dashed #999;
                    text-align: center;
                    font-size: 13px;
                    color: #666;
                }
                @media print {
                    body { padding: 0; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="print-container">
                <div class="print-header">
                    <h1>PHIẾU ĐẶT MÓN</h1>
                    <p>Hệ thống đặt món QR Code</p>
                </div>

                <div class="order-info">
                    <div class="info-item"><strong>Mã phiếu:</strong> ${orderCode}</div>
                    <div class="info-item"><strong>Bàn:</strong> ${tableNumber}</div>
                    <div class="info-item"><strong>Ngày tạo:</strong> ${createdAt}</div>
                    <div class="info-item"><strong>Cập nhật:</strong> ${updatedAt}</div>
                    <div class="info-item" style="grid-column: 1 / -1;">
                        <strong>Trạng thái:</strong> 
                        <span class="status-badge ${getStatusClassForPrint(status)}">${status}</span>
                    </div>
                </div>

                <table class="items-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Tên món</th>
                            <th>SL</th>
                            <th>Đơn giá</th>
                            <th>Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${itemsHtml}
                    </tbody>
                </table>

                <div class="print-footer">
                    <p style="margin-top: 5px; font-size: 11px;">In lúc: ${new Date().toLocaleString('vi-VN')}</p>
                </div>
            </div>

            <div class="no-print" style="text-align: center; margin-top: 20px;">
                <button onclick="window.print()" style="padding: 10px 30px; font-size: 16px; cursor: pointer; background: #0d6efd; color: white; border: none; border-radius: 5px;">In phiếu</button>
                <button onclick="window.close()" style="padding: 10px 30px; font-size: 16px; cursor: pointer; background: #6c757d; color: white; border: none; border-radius: 5px; margin-left: 10px;">Đóng</button>
            </div>
        </body>
        </html>
    `);

    printWindow.document.close();
    printWindow.focus();
}

function getStatusClassForPrint(status) {
    switch(status) {
        case 'Chờ xác nhận': return 'status-pending';
        case 'Đang xử lý': return 'status-processing';
        case 'Hoàn thành': return 'status-completed';
        default: return '';
    }
}

function formatCurrency(value) {
    return Number(value || 0).toLocaleString('vi-VN') + ' ₫';
}

function formatDate(value) {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return value;
    return date.toLocaleString('vi-VN');
}

function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function getOrderStatusValue(order) {
    if (!order) return '';
    return order.status ?? order.trangthai ?? order.TRANGTHAI ?? '';
}

function getOrderBadgeClass(status) {
    switch (status) {
        case 'Chờ xác nhận':
        case 'Chưa thanh toán':
        case 'Đang xử lý':
            return 'bg-warning text-dark';
        case 'Hoàn thành':
            return 'bg-success';
        default:
            return 'bg-secondary';
    }
}

function getTableStatusClass(status) {
    switch (status?.toLowerCase()) {
        case 'đang sử dụng':
            return 'bg-danger';
        case 'trống':
        case 'free':
            return 'bg-success';
        default:
            return 'bg-secondary';
    }
}

function updateCheckoutButtonState(orders) {
    const button = getElement('checkoutTableButton');
    checkoutTotalAmount = orders.reduce((sum, order) => sum + (parseFloat(order.total_amount) || 0), 0);
    if (!button) return;
    
    // Check if table is already paid
    const selectedSummary = orderSummaries.find(s => s.table_id === selectedTableId);
    const isPaid = selectedSummary?.payment_status === 'Đã thanh toán';
    
    // Check if all orders are completed
    const allOrdersCompleted = orders.length > 0 && orders.every(order => {
        const status = getOrderStatusValue(order) || 'Chờ xác nhận';
        return status === 'Hoàn thành';
    });
    
    // Reset button styling first
    button.classList.remove('btn-secondary', 'btn-success');
    
    // Update button based on payment status
    if (isPaid) {
        button.disabled = true;
        button.title = 'Bàn này đã thanh toán';
        button.innerHTML = '<i class="fas fa-check-circle"></i> Đã thanh toán';
        button.classList.add('btn-secondary');
    } else {
        button.innerHTML = '<i class="fas fa-credit-card"></i> Thanh toán bàn';
        button.classList.add('btn-success');
        
        if (!selectedTableId || orders.length === 0) {
            button.disabled = true;
            button.title = 'Chưa có đơn hàng để thanh toán';
        } else if (!allOrdersCompleted) {
            button.disabled = true;
            button.title = 'Tất cả phiếu phải hoàn thành trước khi thanh toán';
        } else {
            button.disabled = false;
            button.title = 'Thanh toán bàn';
        }
    }
}

function openCheckoutModal() {
    // Check if table is already paid
    const selectedSummary = orderSummaries.find(s => s.table_id === selectedTableId);
    const isPaid = selectedSummary?.payment_status === 'Đã thanh toán';
    
    if (isPaid) {
        showToast('Bàn này đã được thanh toán', 'info');
        return;
    }
    
    if (!selectedTableId || currentTableOrders.length === 0) {
        showToast('Chưa có đơn hàng chưa thanh toán cho bàn này', 'error');
        return;
    }
    
    // Check if all orders are completed
    const allOrdersCompleted = currentTableOrders.every(order => {
        const status = getOrderStatusValue(order) || 'Chờ xác nhận';
        return status === 'Hoàn thành';
    });
    
    if (!allOrdersCompleted) {
        showToast('Tất cả phiếu phải hoàn thành trước khi thanh toán', 'error');
        return;
    }

    const totalEl = getElement('checkoutModalTotal');
    if (totalEl) {
        totalEl.textContent = formatCurrency(checkoutTotalAmount);
    }

    const amountInput = getElement('checkoutAmountInput');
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
    const form = getElement('checkoutForm');
    if (form) {
        form.reset();
    }
    updateCheckoutChangeDisplay();
}

function updateCheckoutChangeDisplay() {
    const changeEl = getElement('checkoutChangeText');
    const amountInput = getElement('checkoutAmountInput');
    if (!changeEl) return;
    const paid = parseFloat(amountInput?.value || 0);
    const change = Math.max(0, paid - checkoutTotalAmount);
    changeEl.textContent = formatCurrency(change);
}

function handlePaymentMethodChange() {
    const paymentMethod = getElement('checkoutPaymentMethod')?.value;
    const amountDiv = getElement('checkoutAmountDiv');
    const changeDiv = getElement('checkoutChangeDiv');
    const amountInput = getElement('checkoutAmountInput');
    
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
    if (!selectedTableId) {
        showToast('Vui lòng chọn bàn trước khi thanh toán', 'error');
        return;
    }

    if (currentTableOrders.length === 0) {
        showToast('Không có đơn hàng để thanh toán', 'error');
        return;
    }
    
    // Verify all orders are completed before checkout
    const allOrdersCompleted = currentTableOrders.every(order => {
        const status = getOrderStatusValue(order) || 'Chờ xác nhận';
        return status === 'Hoàn thành';
    });
    
    if (!allOrdersCompleted) {
        const pendingCount = currentTableOrders.filter(order => {
            const status = getOrderStatusValue(order) || 'Chờ xác nhận';
            return status !== 'Hoàn thành';
        }).length;
        showToast(`Còn ${pendingCount} phiếu chưa hoàn thành. Vui lòng cập nhật trạng thái trước khi thanh toán`, 'warning');
        return;
    }

    const paymentMethod = (getElement('checkoutPaymentMethod')?.value || '').trim();
    let amountPaid = parseFloat(getElement('checkoutAmountInput')?.value || 0);
    const note = (getElement('checkoutNote')?.value || '').trim();

    if (!paymentMethod) {
        showToast('Phương thức thanh toán không được để trống', 'error');
        return;
    }

    // For MoMo and VietQR, use exact total amount
    if (paymentMethod === 'momo' || paymentMethod === 'VietQR') {
        amountPaid = checkoutTotalAmount;
    } else {
        // For cash and bank transfer, validate amount
        if (Number.isNaN(amountPaid) || amountPaid < checkoutTotalAmount) {
            showToast('Số tiền khách đưa phải lớn hơn hoặc bằng tổng đơn', 'error');
            return;
        }
    }

    showLoader();
    try {
        const response = await fetch(`${API_BASE_URL}tables/${selectedTableId}/checkout`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                payment_method: paymentMethod,
                amount_paid: amountPaid,
                note
            })
        });
        const payload = await response.json();

        if (payload.status !== 'success') {
            throw new Error(payload.message || 'Không thể thanh toán bàn');
        }

        // If MoMo, redirect to payment URL
        if (payload.data && payload.data.momo_pay_url) {
            window.location.href = payload.data.momo_pay_url;
            return;
        }

        // If VietQR, show QR code (admin can show to customer)
        if (payload.data && payload.data.vietqr_url) {
            showVietQRModal(payload.data);
            return;
        }

        showToast(payload.message || 'Thanh toán thành công', 'success');
        closeCheckoutModal();
        
        // After payment, the table should disappear from the list
        // Clear selection and reload
        selectedOrderId = null;
        selectedTableNumber = null;
        selectedTableId = null;
        currentTableOrders = [];
        
        // Reload order summaries without keeping selection
        await loadOrderSummaries({ keepSelection: false });
    } catch (error) {
        console.error('Lỗi khi thanh toán bàn:', error);
        showToast(error.message || 'Không thể thanh toán bàn', 'error');
    } finally {
        hideLoader();
    }
}

function reloadSelectedTableOrders() {
    if (selectedTableNumber) {
        loadTableOrders(selectedTableNumber);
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
                            <span class="value">${qrData.account_name}</span>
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
                        Vui lòng cho khách quét mã QR bằng app ngân hàng để thanh toán. 
                        Sau khi xác nhận khách đã chuyển khoản thành công, nhấn "Xác nhận thanh toán".
                    </div>
                </div>
                <div class="vietqr-modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeVietQRModal()">Đóng</button>
                    <button type="button" class="btn btn-success" onclick="confirmVietQRPayment(${qrData.amount})">Xác nhận thanh toán</button>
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
    if (!confirm('Xác nhận khách hàng đã hoàn tất chuyển khoản?')) {
        return;
    }
    
    if (!selectedTableId) {
        showToast('Không xác định được bàn để thanh toán', 'error');
        return;
    }
    
    showLoader();
    try {
        // Mark payment as completed (manual confirmation)
        const response = await fetch(`${API_BASE_URL}tables/${selectedTableId}/checkout`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                payment_method: 'VietQR',
                amount_paid: amount,
                note: 'Đã xác nhận thanh toán VietQR',
                confirmed: true
            })
        });
        
        const payload = await response.json();
        
        if (payload.status === 'success') {
            showToast('Xác nhận thanh toán thành công!', 'success');
            closeVietQRModal();
            
            // Clear selection and reload after VietQR payment
            selectedOrderId = null;
            selectedTableNumber = null;
            selectedTableId = null;
            currentTableOrders = [];
            
            await loadOrderSummaries({ keepSelection: false });
        } else {
            throw new Error(payload.message || 'Không thể xác nhận thanh toán');
        }
    } catch (error) {
        console.error('Error confirming payment:', error);
        showToast(error.message || 'Không thể xác nhận thanh toán', 'error');
    } finally {
        hideLoader();
    }
}

// ===== CHỨC NĂNG IN HÓA ĐƠN =====
function printTableInvoice() {
    if (!selectedOrderId) {
        showToast('Vui lòng chọn đơn hàng để in hóa đơn', 'warning');
        return;
    }
    
    if (!currentTableOrders || currentTableOrders.length === 0) {
        showToast('Đơn hàng này chưa có phiếu đặt món để in', 'warning');
        return;
    }
    
    const summary = orderSummaries.find(s => s.order_id === selectedOrderId);
    const totalAmount = summary ? parseFloat(summary.total_amount) || 0 : 0;
    const paymentStatus = summary?.payment_status || 'Chưa thanh toán';
    
    // Tạo nội dung hóa đơn
    const invoiceContent = generateInvoiceHTML(selectedTableNumber, currentTableOrders, totalAmount, paymentStatus);
    
    // Mở cửa sổ in
    const printWindow = window.open('', '_blank', 'width=400,height=600');
    if (!printWindow) {
        showToast('Không thể mở cửa sổ in. Vui lòng cho phép popup.', 'error');
        return;
    }
    
    printWindow.document.write(invoiceContent);
    printWindow.document.close();
    printWindow.focus();
    
    // Tự động in sau khi load xong
    setTimeout(() => {
        printWindow.print();
    }, 300);
}

function generateInvoiceHTML(tableNumber, orders, totalAmount, paymentStatus) {
    const now = new Date();
    const dateStr = now.toLocaleDateString('vi-VN');
    const timeStr = now.toLocaleTimeString('vi-VN');
    
    // Gom tất cả items từ các đơn hàng
    let allItems = [];
    orders.forEach(order => {
        if (order.items && order.items.length > 0) {
            order.items.forEach(item => {
                allItems.push({
                    name: item.name || item.TENMON || 'Món ăn',
                    qty: parseInt(item.quantity || item.SOLUONG || 1),
                    price: parseFloat(item.price || item.DONGIA || item.GIAMON || 0),
                    note: item.note || item.GHICHUMON || item.GHICHU || ''
                });
            });
        }
    });
    
    // Tạo HTML cho danh sách món
    const itemsHTML = allItems.map(item => `
        <tr>
            <td style="text-align:left;padding:4px 0;">${escapeHtml(item.name)}${item.note ? '<br><small style="color:#666;">(' + escapeHtml(item.note) + ')</small>' : ''}</td>
            <td style="text-align:center;padding:4px 0;">${item.qty}</td>
            <td style="text-align:right;padding:4px 0;">${formatCurrency(item.price)}</td>
            <td style="text-align:right;padding:4px 0;">${formatCurrency(item.qty * item.price)}</td>
        </tr>
    `).join('');
    
    return `
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hóa đơn - Bàn ${tableNumber}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            width: 80mm;
            padding: 10px;
            background: white;
        }
        .header { text-align: center; margin-bottom: 15px; border-bottom: 1px dashed #000; padding-bottom: 10px; }
        .header h1 { font-size: 16px; margin-bottom: 5px; }
        .header p { font-size: 11px; color: #333; }
        .info { margin-bottom: 10px; }
        .info p { margin: 3px 0; }
        .info strong { display: inline-block; width: 80px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th { text-align: left; border-bottom: 1px solid #000; padding: 5px 0; font-size: 11px; }
        th:nth-child(2), th:nth-child(3), th:nth-child(4) { text-align: center; }
        td { font-size: 11px; vertical-align: top; }
        .total-section { border-top: 1px dashed #000; padding-top: 10px; margin-top: 10px; }
        .total-row { display: flex; justify-content: space-between; margin: 5px 0; }
        .total-row.grand { font-size: 14px; font-weight: bold; border-top: 1px solid #000; padding-top: 5px; margin-top: 5px; }
        .footer { text-align: center; margin-top: 15px; border-top: 1px dashed #000; padding-top: 10px; font-size: 11px; }
        .status { padding: 5px 10px; border-radius: 3px; display: inline-block; margin: 5px 0; }
        .status.paid { background: #d4edda; color: #155724; }
        .status.unpaid { background: #fff3cd; color: #856404; }
        @media print {
            body { width: 80mm; }
            @page { size: 80mm auto; margin: 0; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>QR ORDERING SYSTEM</h1>
        <p>Nhà hàng / Quán ăn</p>
        <p>Địa chỉ: ...</p>
        <p>SĐT: ...</p>
    </div>
    
    <div class="info">
        <p><strong>Bàn:</strong> ${tableNumber}</p>
        <p><strong>Ngày:</strong> ${dateStr}</p>
        <p><strong>Giờ:</strong> ${timeStr}</p>
        <p><strong>Trạng thái:</strong> <span class="status ${paymentStatus === 'Đã thanh toán' ? 'paid' : 'unpaid'}">${paymentStatus}</span></p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th style="width:40%">Món</th>
                <th style="width:15%">SL</th>
                <th style="width:20%">Đơn giá</th>
                <th style="width:25%">T.Tiền</th>
            </tr>
        </thead>
        <tbody>
            ${itemsHTML}
        </tbody>
    </table>
    
    <div class="total-section">
        <div class="total-row grand">
            <span>TỔNG CỘNG:</span>
            <span>${formatCurrency(totalAmount)}</span>
        </div>
    </div>
    
    <div class="footer">
        <p>Cảm ơn quý khách!</p>
        <p>Hẹn gặp lại!</p>
        <p style="margin-top:10px;font-size:10px;">--- Hóa đơn ---</p>
    </div>
</body>
</html>
    `;
}
