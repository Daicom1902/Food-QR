// Payments Management JavaScript
let currentPage = 1;
let totalPages = 1;
let paymentsData = [];
let filteredData = [];
let currentPaymentStatus = 'all'; // all, paid, unpaid
let selectedPaymentId = null;

document.addEventListener('DOMContentLoaded', function() {
    console.log('Payments page loaded');
    initializePage();
});

function initializePage() {
    loadPayments();
}

async function loadPayments() {
    try {
        showLoadingState();
        
        const statusFilter = document.getElementById('filterPaymentStatus')?.value || 'all';
        const response = await fetch(`${API_BASE_URL}payments?status=${statusFilter}`);
        const data = await response.json();
        
        if (data.status === 'success') {
            paymentsData = data.data || [];
            filteredData = paymentsData;
            renderPayments();
        } else {
            showError(data.message || 'Không thể tải dữ liệu thanh toán');
        }
    } catch (error) {
        console.error('Error loading payments:', error);
        showError('Không thể tải dữ liệu thanh toán');
    }
}

function applyFilters() {
    loadPayments();
}

function renderPayments() {
    const tbody = document.getElementById('paymentsTableBody');
    const itemsPerPage = 20;
    const startIndex = (currentPage - 1) * itemsPerPage;
    const endIndex = startIndex + itemsPerPage;
    const pageData = filteredData.slice(startIndex, endIndex);
    
    if (pageData.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7">
                    <div class="empty-state">
                        <i class="fas fa-receipt"></i>
                        <h5>Chưa có giao dịch thanh toán</h5>
                        <p>Chưa có giao dịch thanh toán nào trong ngày hôm nay.</p>
                    </div>
                </td>
            </tr>
        `;
        updatePaginationInfo(0, 0, 0);
        renderPagination(0);
        return;
    }
    
    const rows = pageData.map(payment => createPaymentRow(payment)).join('');
    tbody.innerHTML = rows;
    
    totalPages = Math.ceil(filteredData.length / itemsPerPage);
    updatePaginationInfo(startIndex + 1, Math.min(endIndex, filteredData.length), filteredData.length);
    renderPagination(totalPages);
}

function createPaymentRow(payment) {
    const paymentStatus = payment.payment_status || 'paid';
    const paymentId = payment.MATT_BAN || payment.id;
    const dateTime = formatDateTime(payment.NGAYTHANHTOAN);
    const tableNumber = payment.table_number || 'N/A';
    const totalAmount = parseFloat(payment.TOTAL_AMOUNT) || 0;
    
    if (paymentStatus === 'unpaid') {
        // Unpaid order row
        const orderCount = payment.order_count || 0;
        return `
            <tr style="background-color: #fff3cd;">
                <td><span class="badge bg-warning text-dark">Chưa TT</span></td>
                <td><strong>Bàn ${tableNumber}</strong></td>
                <td class="text-muted">${dateTime}</td>
                <td><strong class="text-danger">${formatCurrency(totalAmount)}</strong></td>
                <td><span class="badge bg-info">${orderCount} phiếu</span></td>
                <td><span class="badge bg-warning text-dark">Chưa thanh toán</span></td>
                <td>
                    <div class="d-flex gap-1 justify-content-center">
                        <button class="btn btn-sm btn-outline-primary" onclick="goToOrderPage(${payment.table_id})" title="Xem đơn hàng">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-success" onclick="goToCheckout(${payment.table_id})" title="Thanh toán">
                            <i class="fas fa-credit-card"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    } else {
        // Paid order row
        const amountPaid = parseFloat(payment.AMOUNT_PAID) || 0;
        const method = payment.PAYMENT_METHOD || 'N/A';
        const methodBadge = getPaymentMethodBadge(method);
        
        return `
            <tr style="background-color: #d1e7dd;">
                <td><strong>#${paymentId}</strong></td>
                <td><strong>Bàn ${tableNumber}</strong></td>
                <td class="text-muted">${dateTime}</td>
                <td><strong class="text-success">${formatCurrency(totalAmount)}</strong></td>
                <td>${formatCurrency(amountPaid)}</td>
                <td>${methodBadge}</td>
                <td>
                    <div class="d-flex gap-1 justify-content-center">
                        <button class="btn btn-sm btn-outline-info" onclick="viewPaymentDetail(${paymentId})" title="Xem chi tiết">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-secondary" onclick="printPayment(${paymentId})" title="In hóa đơn">
                            <i class="fas fa-print"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }
}

function goToOrderPage(tableId) {
    window.location.href = '/Quanly/public/admin/orders';
}

function goToCheckout(tableId) {
    window.location.href = '/Quanly/public/admin/orders?table=' + tableId;
}

function getPaymentMethodBadge(method) {
    const badges = {
        'Tiền mặt': '<span class="payment-method-badge payment-method-cash"><i class="fas fa-money-bill"></i> Tiền mặt</span>',
        'VietQR': '<span class="payment-method-badge payment-method-vietqr"><i class="fas fa-qrcode"></i> VietQR</span>',
        'momo': '<span class="payment-method-badge payment-method-momo"><i class="fas fa-mobile-alt"></i> MoMo</span>'
    };
    return badges[method] || `<span class="payment-method-badge">${method}</span>`;
}

function getStatusBadge(status) {
    const badges = {
        'completed': '<span class="status-badge status-completed"><i class="fas fa-check-circle"></i> Hoàn thành</span>',
        'pending': '<span class="status-badge status-pending"><i class="fas fa-clock"></i> Chờ xử lý</span>',
        'cancelled': '<span class="status-badge status-cancelled"><i class="fas fa-times-circle"></i> Đã hủy</span>'
    };
    return badges[status] || badges['completed'];
}

function parseOrderIds(orderIdsJson) {
    try {
        const parsed = JSON.parse(orderIdsJson || '{}');
        const donhang = parsed.donhang || [];
        const phieudathang = parsed.phieudathang || [];
        
        const allIds = [...donhang, ...phieudathang];
        if (allIds.length === 0) return 'N/A';
        if (allIds.length <= 3) return allIds.map(id => `#${id}`).join(', ');
        return `${allIds.slice(0, 3).map(id => `#${id}`).join(', ')} +${allIds.length - 3}`;
    } catch {
        return 'N/A';
    }
}

async function viewPaymentDetail(paymentId) {
    selectedPaymentId = paymentId;
    
    try {
        const response = await fetch(`${API_BASE_URL}payments/${paymentId}`);
        const data = await response.json();
        
        if (data.status === 'success') {
            showPaymentDetailModal(data.data);
        } else {
            showToast(data.message || 'Không thể tải chi tiết thanh toán', 'error');
        }
    } catch (error) {
        console.error('Error loading payment detail:', error);
        showToast('Không thể tải chi tiết thanh toán', 'error');
    }
}

function showPaymentDetailModal(payment) {
    const modal = document.getElementById('paymentDetailModal');
    const content = document.getElementById('paymentDetailContent');
    
    const dateTime = formatDateTime(payment.NGAYTHANHTOAN);
    const tableNumber = payment.table_number || payment.BANSO || 'N/A';
    const totalAmount = parseFloat(payment.TOTAL_AMOUNT) || 0;
    const amountPaid = parseFloat(payment.AMOUNT_PAID) || 0;
    const changeAmount = parseFloat(payment.CHANGE_AMOUNT) || 0;
    const method = payment.PAYMENT_METHOD || 'N/A';
    const status = payment.STATUS || 'completed';
    const note = payment.NOTE || 'Không có ghi chú';
    
    content.innerHTML = `
        <div class="payment-detail-section">
            <h6><i class="fas fa-info-circle"></i> Thông tin giao dịch</h6>
            <div class="detail-row">
                <span class="detail-label">Mã thanh toán:</span>
                <span class="detail-value">#${payment.MATT_BAN || payment.id}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Ngày giờ:</span>
                <span class="detail-value">${dateTime}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Bàn:</span>
                <span class="detail-value">Bàn ${tableNumber}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Phương thức:</span>
                <span class="detail-value">${getPaymentMethodBadge(method)}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Trạng thái:</span>
                <span class="detail-value">${getStatusBadge(status)}</span>
            </div>
        </div>
        
        <div class="payment-detail-section">
            <h6><i class="fas fa-dollar-sign"></i> Chi tiết số tiền</h6>
            <div class="detail-row">
                <span class="detail-label">Tổng đơn hàng:</span>
                <span class="detail-value">${formatCurrency(totalAmount)}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Tiền khách đưa:</span>
                <span class="detail-value">${formatCurrency(amountPaid)}</span>
            </div>
            ${changeAmount > 0 ? `
            <div class="detail-row">
                <span class="detail-label">Tiền thối:</span>
                <span class="detail-value">${formatCurrency(changeAmount)}</span>
            </div>
            ` : ''}
            <div class="detail-row highlight">
                <span class="detail-label">Thực thu:</span>
                <span class="detail-value">${formatCurrency(totalAmount)}</span>
            </div>
        </div>
        
        <div class="payment-detail-section">
            <h6><i class="fas fa-sticky-note"></i> Ghi chú</h6>
            <p class="text-muted">${escapeHtml(note)}</p>
        </div>
    `;
    
    modal.classList.remove('d-none');
}

function closePaymentDetailModal() {
    const modal = document.getElementById('paymentDetailModal');
    modal.classList.add('d-none');
    selectedPaymentId = null;
}

function printPayment(paymentId) {
    const payment = filteredData.find(p => (p.MATT_BAN || p.id) == paymentId);
    if (!payment) {
        showToast('Không tìm thấy thông tin thanh toán', 'error');
        return;
    }
    
    printPaymentReceipt(payment);
}

async function printPaymentReceipt(payment = null) {
    if (!payment && selectedPaymentId) {
        payment = filteredData.find(p => (p.MATT_BAN || p.id) == selectedPaymentId);
    }
    
    if (!payment) {
        showToast('Không tìm thấy thông tin thanh toán', 'error');
        return;
    }
    
    // Fetch detailed payment info with order items
    showLoader();
    try {
        const response = await fetch(`${API_BASE_URL}payments/${payment.MATT_BAN || payment.id}`);
        const result = await response.json();
        
        if (result.status !== 'success' || !result.data) {
            throw new Error('Không thể tải chi tiết thanh toán');
        }
        
        payment = result.data;
    } catch (error) {
        console.error('Error fetching payment details:', error);
        showToast('Không thể tải chi tiết thanh toán', 'error');
        hideLoader();
        return;
    } finally {
        hideLoader();
    }
    
    const dateTime = formatDateTime(payment.NGAYTHANHTOAN);
    const tableNumber = payment.table_number || payment.BANSO || 'N/A';
    const totalAmount = parseFloat(payment.TOTAL_AMOUNT) || 0;
    const amountPaid = parseFloat(payment.AMOUNT_PAID) || 0;
    const changeAmount = parseFloat(payment.CHANGE_AMOUNT) || 0;
    const method = payment.PAYMENT_METHOD || 'N/A';
    
    // Build order forms and items HTML
    let orderFormsHTML = '';
    if (payment.order_forms && payment.order_forms.length > 0) {
        orderFormsHTML = '<div class="divider"></div><div class="items-section">';
        payment.order_forms.forEach((orderForm, index) => {
            orderFormsHTML += `
                <div class="order-form-section" style="margin: 10px 0;">
                    <div style="font-weight: 600; margin-bottom: 5px; border-bottom: 1px solid #ddd; padding-bottom: 5px;">
                        Phiếu đặt #${orderForm.MAPHIEUDATHANG} - ${formatDateTime(orderForm.NGAYDAT)}
                    </div>`;
            
            if (orderForm.items && orderForm.items.length > 0) {
                orderForm.items.forEach(item => {
                    const itemTotal = parseFloat(item.GIAMON) * parseInt(item.SOLUONG);
                    orderFormsHTML += `
                        <div class="item-row" style="display: flex; justify-content: space-between; padding: 5px 0; font-size: 13px;">
                            <div style="flex: 1;">
                                <div>${item.TENMON}</div>
                                ${item.GHICHUMON ? `<div style="font-size: 11px; color: #666; font-style: italic;">Ghi chú: ${item.GHICHUMON}</div>` : ''}
                            </div>
                            <div style="width: 80px; text-align: right;">${item.SOLUONG} x ${formatCurrency(parseFloat(item.GIAMON))}</div>
                            <div style="width: 100px; text-align: right; font-weight: 600;">${formatCurrency(itemTotal)}</div>
                        </div>`;
                });
            }
            
            orderFormsHTML += `</div>`;
        });
        orderFormsHTML += '</div>';
    }
    
    const printWindow = window.open('', '_blank', 'width=800,height=600');
    if (!printWindow) {
        showToast('Vui lòng cho phép popup để in hóa đơn', 'error');
        return;
    }
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Hóa đơn thanh toán #${payment.MATT_BAN || payment.id}</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: 'Segoe UI', Arial, sans-serif;
                    padding: 20px;
                    background: #fff;
                }
                .receipt {
                    max-width: 400px;
                    margin: 0 auto;
                    border: 2px solid #333;
                    padding: 20px;
                }
                .header {
                    text-align: center;
                    border-bottom: 2px dashed #333;
                    padding-bottom: 15px;
                    margin-bottom: 15px;
                }
                .header h1 {
                    font-size: 24px;
                    margin-bottom: 5px;
                }
                .header p {
                    font-size: 14px;
                    color: #666;
                }
                .info-row {
                    display: flex;
                    justify-content: space-between;
                    padding: 8px 0;
                    font-size: 14px;
                }
                .info-label {
                    font-weight: 600;
                }
                .divider {
                    border-top: 1px dashed #666;
                    margin: 15px 0;
                }
                .items-section {
                    margin: 15px 0;
                }
                .order-form-section {
                    margin: 10px 0;
                    padding: 10px;
                    background: #f9f9f9;
                    border-radius: 5px;
                }
                .item-row {
                    border-bottom: 1px dotted #ddd;
                    padding: 5px 0;
                }
                .item-row:last-child {
                    border-bottom: none;
                }
                .total-section {
                    background: #f0f0f0;
                    padding: 15px;
                    margin: 15px 0;
                    border-radius: 5px;
                }
                .total-row {
                    display: flex;
                    justify-content: space-between;
                    padding: 5px 0;
                    font-size: 16px;
                    font-weight: 700;
                }
                .footer {
                    text-align: center;
                    margin-top: 20px;
                    padding-top: 15px;
                    border-top: 2px dashed #333;
                    font-size: 12px;
                    color: #666;
                }
                @media print {
                    body { padding: 0; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="receipt">
                <div class="header">
                    <h1>HÓA ĐƠN THANH TOÁN</h1>
                    <p>Mã: #${payment.MATT_BAN || payment.id}</p>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Ngày giờ:</span>
                    <span>${dateTime}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Bàn:</span>
                    <span>Bàn ${tableNumber}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Phương thức:</span>
                    <span>${method}</span>
                </div>
                
                ${orderFormsHTML}
                
                <div class="divider"></div>
                
                <div class="info-row">
                    <span class="info-label">Tổng cộng:</span>
                    <span>${formatCurrency(totalAmount)}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tiền khách đưa:</span>
                    <span>${formatCurrency(amountPaid)}</span>
                </div>
                ${changeAmount > 0 ? `
                <div class="info-row">
                    <span class="info-label">Tiền thối:</span>
                    <span>${formatCurrency(changeAmount)}</span>
                </div>
                ` : ''}
                
                <div class="total-section">
                    <div class="total-row">
                        <span>THỰC THU:</span>
                        <span>${formatCurrency(totalAmount)}</span>
                    </div>
                </div>
                
                <div class="footer">
                    <p>Cảm ơn quý khách!</p>
                    <p>In lúc: ${new Date().toLocaleString('vi-VN')}</p>
                </div>
            </div>
            
            <div class="no-print" style="text-align: center; margin-top: 20px;">
                <button onclick="window.print()" style="padding: 10px 30px; font-size: 16px; cursor: pointer; background: #0d6efd; color: white; border: none; border-radius: 5px;">In hóa đơn</button>
                <button onclick="window.close()" style="padding: 10px 30px; font-size: 16px; cursor: pointer; background: #6c757d; color: white; border: none; border-radius: 5px; margin-left: 10px;">Đóng</button>
            </div>
        </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.focus();
}

function refreshPayments() {
    loadPayments();
    showToast('Đã làm mới dữ liệu', 'success');
}

// Pagination functions
function renderPagination(totalPages) {
    const pagination = document.getElementById('pagination');
    
    if (totalPages <= 1) {
        pagination.innerHTML = '';
        return;
    }
    
    let html = '';
    
    // Previous button
    html += `
        <li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="changePage(${currentPage - 1}); return false;">
                <i class="fas fa-chevron-left"></i>
            </a>
        </li>
    `;
    
    // Page numbers
    for (let i = 1; i <= totalPages; i++) {
        if (i === 1 || i === totalPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
            html += `
                <li class="page-item ${i === currentPage ? 'active' : ''}">
                    <a class="page-link" href="#" onclick="changePage(${i}); return false;">${i}</a>
                </li>
            `;
        } else if (i === currentPage - 3 || i === currentPage + 3) {
            html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    // Next button
    html += `
        <li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="changePage(${currentPage + 1}); return false;">
                <i class="fas fa-chevron-right"></i>
            </a>
        </li>
    `;
    
    pagination.innerHTML = html;
}

function changePage(page) {
    if (page < 1 || page > totalPages) return;
    currentPage = page;
    renderPayments();
}

function updatePaginationInfo(start, end, total) {
    document.getElementById('paginationInfo').textContent = `Hiển thị ${start} - ${end} trong tổng ${total} kết quả`;
}

// Utility functions
function showLoadingState() {
    const tbody = document.getElementById('paymentsTableBody');
    tbody.innerHTML = `
        <tr>
            <td colspan="7" class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Đang tải...</span>
                </div>
                <p class="mt-2 text-muted">Đang tải dữ liệu thanh toán...</p>
            </td>
        </tr>
    `;
}

function showError(message) {
    const tbody = document.getElementById('paymentsTableBody');
    tbody.innerHTML = `
        <tr>
            <td colspan="7">
                <div class="empty-state">
                    <i class="fas fa-exclamation-triangle text-danger"></i>
                    <h5>Lỗi</h5>
                    <p>${escapeHtml(message)}</p>
                </div>
            </td>
        </tr>
    `;
}

function formatCurrency(value) {
    return Number(value || 0).toLocaleString('vi-VN') + ' ₫';
}

function formatDateTime(value) {
    if (!value) return '-';
    const date = new Date(value);
    if (isNaN(date.getTime())) return value;
    return date.toLocaleString('vi-VN');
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
