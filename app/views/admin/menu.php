<?php
/**
 * Menu Management View
 */
$title = 'Quản lý Món ăn - QR Ordering System';
$currentPage = 'menu';
$additionalCSS = ['/Quanly/public/css/css/menu.css'];
$additionalJS = ['/Quanly/public/js/menu.js'];

ob_start();
?>

<!-- Menu Management Content -->
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-utensils"></i> Quản lý Món ăn</h1>
        <p class="text-muted">Thêm, sửa, xóa món ăn trong menu</p>
    </div>
    <div class="col-auto">
        <button class="btn btn-primary" id="openMenuModalButton">
            <i class="fas fa-plus"></i> Thêm món mới
        </button>
    </div>
</div>

<!-- Search & Filter -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <input type="text" class="form-control" id="searchInput" placeholder="Tìm kiếm món ăn...">
            </div>
            <div class="col-md-3">
                <select class="form-select" id="categoryFilter">
                    <option value="">Tất cả danh mục</option>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" id="statusFilter">
                    <option value="">Tất cả trạng thái</option>
                    <!-- Options will be loaded dynamically from database -->
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-secondary w-100" id="searchButton">
                    <i class="fas fa-search"></i> Tìm
                </button>
            </div>
            <div class="col-md-12 d-flex justify-content-end">
                <button class="btn btn-outline-secondary" id="resetFiltersButton">
                    <i class="fas fa-arrow-left"></i> Quay về danh sách
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Menu Items Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Hình ảnh</th>
                        <th>Tên món</th>
                        <th>Danh mục</th>
                        <th>Giá</th>
                        <th>Trạng thái</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody id="menuTableBody">
                    <tr>
                        <td colspan="6" class="text-center">Đang tải...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Menu Item Modal -->
<div class="modal fade" id="menuModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="menuModalLabel">Thêm món mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="menuForm">
                    <input type="hidden" id="menuId">

                    <div class="mb-3">
                        <label for="menuName" class="form-label">Tên món <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="menuName" required>
                    </div>

                    <div class="mb-3">
                        <label for="menuCategory" class="form-label">Danh mục <span class="text-danger">*</span></label>
                        <select class="form-select" id="menuCategory" required>
                            <option value="">-- Chọn danh mục --</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="menuPrice" class="form-label">Giá (₫) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="menuPrice" min="1" step="1000" required>
                    </div>

                    <div class="mb-3">
                        <label for="menuImage" class="form-label">URL hình ảnh</label>
                        <input type="url" class="form-control" id="menuImage" placeholder="https://example.com/image.jpg">
                    </div>

                    <div class="mb-3">
                        <label for="menuImageFile" class="form-label">Hoặc tải ảnh từ máy</label>
                        <input type="file" class="form-control" id="menuImageFile" accept="image/*">
                        <div class="form-text">Nếu chọn file, hệ thống sẽ ưu tiên sử dụng ảnh đã tải lên.</div>
                    </div>

                    <div class="mb-3 text-center">
                        <img id="menuImagePreview" class="img-fluid rounded d-none" alt="Xem trước hình ảnh">
                    </div>

                    <div class="mb-3">
                        <label for="menuStatus" class="form-label">Trạng thái</label>
                        <select class="form-select" id="menuStatus">
                            <!-- Options will be loaded dynamically from database -->
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" id="saveMenuButton">
                    <i class="fas fa-save"></i> Lưu
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Xác nhận xóa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Bạn có chắc chắn muốn xóa món ăn này?</p>
                <p class="text-warning small">
                    <i class="fas fa-exclamation-triangle"></i>
                    Lưu ý: Hành động này không thể hoàn tác.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteButton">
                    <i class="fas fa-trash"></i> Xóa
                </button>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin.php';
?>
