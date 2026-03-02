<?php
$title = 'Quản lý Bàn - QR Ordering System';
$currentPage = 'tables';
$additionalCSS = ['/Quanly/public/css/css/table.css'];
$additionalJS = ['/Quanly/public/js/table.js'];
$isViewOnly = isset($viewOnly) && $viewOnly === true;

ob_start();
?>

<!-- Table Management Content -->
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-table"></i> Quản lý Bàn</h1>
        <p class="text-muted">Quản lý số bàn, trạng thái và mã QR</p>
    </div>
    <?php if (!$isViewOnly): ?>
    <div class="col-auto">
        <button class="btn btn-primary" onclick="resetTableModal('add'); bootstrap.Modal.getOrCreateInstance(document.getElementById('tableModal')).show();">
            <i class="fas fa-plus"></i> Thêm bàn mới
        </button>
    </div>
    <?php endif; ?>
</div>

<!-- Search & Filter -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <input type="text" class="form-control" id="searchTable" placeholder="Tìm kiếm bàn..." onkeyup="searchTable()">
            </div>
            <div class="col-md-3">
                <select class="form-select" id="statusFilter" onchange="filterByStatus()">
                    <option value="">Tất cả trạng thái</option>
                    <option value="trống">Trống</option>
                    <option value="đang sử dụng">Đang sử dụng</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-secondary w-100" onclick="searchTable()">
                    <i class="fas fa-search"></i> Tìm
                </button>
            </div>
            <div class="col-md-3">
                <button class="btn btn-outline-secondary w-100" id="resetTableFiltersButton">
                    <i class="fas fa-arrow-left"></i> Quay về danh sách
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Tables Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="tableTable">
                <thead>
                    <tr>
                        <th>Số Bàn</th>
                        <th>Sức Chứa</th>
                        <th>Trạng Thái</th>
                        <th>Mã QR</th>
                        <th>Hành Động</th>
                    </tr>
                </thead>
                <tbody id="tableTableBody">
                    <tr>
                        <td colspan="5" class="text-center">Đang tải...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Thêm/Sửa Bàn -->
<div class="modal fade" id="tableModal" tabindex="-1" aria-labelledby="tableModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tableModalLabel">Thêm Bàn Mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="tableForm">
                    <input type="hidden" id="tableEditRowIndex">
                    <div class="mb-3" id="tableNumberGroup" style="display: none;">
                        <label for="tableNumber" class="form-label">Số Bàn</label>
                        <input type="text" class="form-control" id="tableNumber" readonly placeholder="Số bàn tự động tạo">
                    </div>
                    <div class="mb-3">
                        <label for="tableCapacity" class="form-label">Sức Chứa <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="tableCapacity" min="1" required placeholder="Số người">
                        <div class="form-text">Nhập số người tối đa có thể ngồi ở bàn này</div>
                    </div>
                    <div class="mb-3" id="tableStatusGroup" style="display: none;">
                        <label for="tableStatus" class="form-label">Trạng Thái</label>
                        <input type="text" class="form-control" id="tableStatus" readonly>
                        <div class="form-text">Trạng thái không thể thay đổi khi sửa bàn</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" id="saveTableBtn" onclick="saveTableItem()">Thêm Bàn</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Xem QR -->
<div class="modal fade" id="qrPreviewModal" tabindex="-1" aria-labelledby="qrPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white border-0" style="padding: 15px 20px;">
                <h6 class="modal-title mb-0" id="qrPreviewModalLabel">
                    <i class="fas fa-qrcode me-2"></i>Mã QR Bàn
                </h6>
            </div>
            <div class="modal-body text-center p-3" style="background: #f8f9fa;">
                <div class="bg-white p-3 rounded shadow-sm">
                    <img id="qrRestaurantLogo" src="" alt="Logo" class="d-none mb-2" style="max-width: 100px; border-radius: 50%;">
                    <h6 id="qrRestaurantName" class="fw-bold text-primary mb-1" style="font-size: 16px;"></h6>
                    <p id="qrRestaurantAddress" class="text-muted mb-0" style="font-size: 12px;"></p>
                    <p id="qrRestaurantPhone" class="text-muted mb-3" style="font-size: 12px;"></p>
                    <div id="qrPreview" class="d-inline-block mb-2" style="border: 2px solid #e9ecef; border-radius: 8px; padding: 8px;"></div>
                    <h6 class="mt-2 fw-bold text-dark mb-0" id="qrTableName" style="font-size: 14px;"></h6>
                </div>
                <p class="text-muted mt-2 mb-0" style="font-size: 11px;">
                    <i class="fas fa-info-circle me-1"></i>
                    Quét mã QR để xem menu và đặt món
                </p>
            </div>
            <div class="modal-footer justify-content-center border-0" style="padding: 10px 20px 15px;">
                <button type="button" class="btn btn-outline-secondary btn-sm me-2" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Đóng
                </button>
                <button type="button" class="btn btn-success btn-sm" id="downloadQRBtn">
                    <i class="fas fa-download me-1"></i>Tải xuống
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteTableModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Xác nhận xóa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Bạn có chắc chắn muốn xóa bàn này?</p>
                <p class="text-warning small">
                    <i class="fas fa-exclamation-triangle"></i>
                    Lưu ý: Hành động này không thể hoàn tác.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteTableButton">
                    <i class="fas fa-trash"></i> Xóa
                </button>
            </div>
        </div>
    </div>
</div>

<div id="toastContainer"></div>

<script src="https://cdn.rawgit.com/davidshimjs/qrcodejs/gh-pages/qrcode.min.js"></script>
<script>
    // Truyền quyền cho JavaScript
    window.TABLE_VIEW_ONLY = <?php echo $isViewOnly ? 'true' : 'false'; ?>;
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin.php';
?>
