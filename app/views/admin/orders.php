<?php
/**
 * Orders Management View (Table-centric)
 */
$title = 'Quản lý Đơn hàng - QR Ordering System';
$currentPage = 'orders';
$additionalCSS = ['/Quanly/public/css/css/order.css'];
$additionalJS = ['/Quanly/public/js/order.js'];

ob_start();
?>

<div class="orders-page">
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card h-100 shadow-sm">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div>
                            <h5 class="mb-0">Danh sách đơn hàng</h5>
                            <small class="text-muted">Chọn đơn hàng để xem và thanh toán</small>
                        </div>
                        <button class="btn btn-sm btn-outline-primary" type="button" onclick="refreshOrderSummaries()">
                            <i class="fas fa-sync"></i>
                        </button>
                    </div>
                    <!-- Bộ lọc trạng thái thanh toán -->
                    <select class="form-select form-select-sm" id="paymentStatusFilter" onchange="filterByPaymentStatus()">
                        <option value="">Tất cả trạng thái</option>
                        <option value="Chưa thanh toán">Chưa thanh toán</option>
                        <option value="Đã thanh toán">Đã thanh toán</option>
                    </select>
                </div>
                <div class="card-body">
                    <div id="orderSummariesList" class="table-card-grid"></div>
                    <div id="orderSummariesEmptyState" class="tables-empty-state d-none">
                        <i class="fas fa-table fa-2x mb-2"></i>
                        <p class="mb-0">Chưa có đơn hàng cần xử lý.</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card h-100 shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="mb-0">Phiếu đặt hàng theo bàn</h5>
                        <p class="text-muted mb-0">
                            Bàn đang chọn: <strong id="selectedTableLabel">Chưa có bàn</strong>
                        </p>
                        <p class="text-muted small mb-0">
                            Trạng thái: <strong id="selectedTableOrdersStatusText">Chưa có đơn hàng</strong> • 
                            Tổng tiền: <strong id="selectedTableTotalAmount" class="text-primary">0 ₫</strong>
                        </p>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn btn-sm btn-outline-secondary" type="button" onclick="reloadSelectedTableOrders()">
                            <i class="fas fa-sync"></i> Làm mới
                        </button>
                        <button id="printInvoiceButton" class="btn btn-sm btn-outline-info" type="button" onclick="printTableInvoice()">
                            <i class="fas fa-print"></i> In hóa đơn
                        </button>
                        <button id="checkoutTableButton" class="btn btn-sm btn-success" type="button">
                            <i class="fas fa-credit-card"></i> Thanh toán
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="tableOrdersContent" class="orders-panel-content"></div>
                    <div id="ordersEmptyState" class="orders-empty-state text-center text-muted d-none">
                        <i class="fas fa-receipt fa-3x mb-2"></i>
                        <p class="mb-0">Chọn một bàn để xem phiếu đặt món hoặc bàn chưa có phiếu nào.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="checkoutModal" class="checkout-modal d-none">
    <div class="checkout-modal-dialog">
        <div class="checkout-modal-header">
            <h5 class="mb-0">Thanh toán bàn</h5>
            <button type="button" class="btn-close" aria-label="Close" onclick="closeCheckoutModal()">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <form id="checkoutForm">
            <div class="checkout-modal-body">
                <p class="mb-2">Tổng cần thanh toán: <strong id="checkoutModalTotal">0 ₫</strong></p>
                <div class="mb-3">
                    <label class="form-label" for="checkoutPaymentMethod">Phương thức thanh toán</label>
                    <select class="form-select" id="checkoutPaymentMethod" name="payment_method" required>
                        <option value="">Chọn phương thức</option>
                        <option value="Tiền mặt">Tiền mặt</option>
                        <option value="VietQR">VietQR</option>
                        <option value="momo">MoMo</option>
                    </select>
                </div>
                <div class="mb-3" id="checkoutAmountDiv">
                    <label class="form-label" for="checkoutAmountInput">Tiền khách đưa</label>
                    <input type="number" min="0" step="100" class="form-control" id="checkoutAmountInput" name="amount_paid" placeholder="Nhập số tiền" required />
                </div>
                <div class="mb-3" id="checkoutChangeDiv">
                    <label class="form-label">Tiền thối lại</label>
                    <p id="checkoutChangeText" class="fst-italic text-success mb-0">0 ₫</p>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="checkoutNote">Ghi chú</label>
                    <textarea class="form-control" id="checkoutNote" name="note" rows="2" placeholder="Ghi chú thanh toán (tùy chọn)"></textarea>
                </div>
            </div>
            <div class="checkout-modal-footer d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary" onclick="closeCheckoutModal()">Hủy</button>
                <button type="submit" class="btn btn-success">Xác nhận thanh toán</button>
            </div>
        </form>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin.php';
?>
