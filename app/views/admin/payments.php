<?php
/**
 * Payments Management View
 */
$title = 'Quản lý Thanh toán - QR Ordering System';
$currentPage = 'payments';
$additionalCSS = ['/Quanly/public/css/css/payments.css'];
$additionalJS = [
    '/Quanly/public/js/api-config.js',
    '/Quanly/public/js/payments.js'
];

ob_start();
?>

<div class="payments-page">
    <div class="page-header mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="h3 mb-1">
                    <i class="fas fa-money-bill-wave"></i>
                    Quản lý Thanh toán
                </h1>
                <p class="text-muted mb-0">Quản lý các giao dịch thanh toán</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-primary" onclick="refreshPayments()">
                    <i class="fas fa-sync"></i> Làm mới
                </button>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Trạng thái thanh toán</label>
                    <select class="form-select" id="filterPaymentStatus" onchange="applyFilters()">
                        <option value="all">Tất cả</option>
                        <option value="unpaid">Chưa thanh toán</option>
                        <option value="paid">Đã thanh toán</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <div class="alert alert-info mb-0" role="alert">
                        <i class="fas fa-info-circle"></i>
                        <strong>Ghi chú:</strong> Hiển thị các đơn hàng chưa thanh toán và lịch sử thanh toán hôm nay
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payments Table -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="paymentsTable">
                    <thead>
                        <tr>
                            <th width="80">Mã TT</th>
                            <th width="100">Bàn</th>
                            <th width="130">Ngày giờ</th>
                            <th width="130">Tổng tiền</th>
                            <th width="130">Khách đưa</th>
                            <th width="130">Phương thức</th>
                            <th width="100">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="paymentsTableBody">
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Đang tải...</span>
                                </div>
                                <p class="mt-2 text-muted">Đang tải danh sách đơn chưa thanh toán...</p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="text-muted" id="paginationInfo">
                    Hiển thị 0 - 0 trong tổng 0 kết quả
                </div>
                <nav>
                    <ul class="pagination mb-0" id="pagination">
                        <!-- Pagination will be generated here -->
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<!-- Payment Detail Modal -->
<div id="paymentDetailModal" class="payment-modal d-none">
    <div class="payment-modal-dialog">
        <div class="payment-modal-header">
            <h5>Chi tiết thanh toán</h5>
            <button type="button" class="btn-close" onclick="closePaymentDetailModal()">
                <span>&times;</span>
            </button>
        </div>
        <div class="payment-modal-body" id="paymentDetailContent">
            <!-- Content will be loaded here -->
        </div>
        <div class="payment-modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closePaymentDetailModal()">Đóng</button>
            <button type="button" class="btn btn-primary" onclick="printPaymentReceipt()">
                <i class="fas fa-print"></i> In hóa đơn
            </button>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin.php';
?>
