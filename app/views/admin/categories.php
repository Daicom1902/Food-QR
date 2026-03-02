<?php
/**
 * Category Management View
 */
$title = 'Quản lý Danh mục - QR Ordering System';
$currentPage = 'categories';
$additionalCSS = ['/Quanly/public/css/css/categories.css'];
$additionalJS = ['/Quanly/public/js/api-config.js', '/Quanly/public/js/categories.js'];

ob_start();
?>

<!-- Category Management Content -->
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-list"></i> Quản lý Danh mục</h1>
        <p class="text-muted">Thêm, sửa, xóa danh mục món ăn</p>
    </div>
    <div class="col-auto">
        <button class="btn btn-primary" id="openCategoryModalButton">
            <i class="fas fa-plus"></i> Thêm danh mục mới
        </button>
    </div>
</div>

<!-- Search & Filter -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <input type="text" class="form-control" id="searchInput" placeholder="Tìm kiếm danh mục...">
            </div>
            <div class="col-md-3">
                <button class="btn btn-secondary w-100" id="searchButton">
                    <i class="fas fa-search"></i> Tìm kiếm
                </button>
            </div>
            <div class="col-md-3">
                <button class="btn btn-outline-secondary w-100" id="resetFiltersButton">
                    <i class="fas fa-arrow-left"></i> Quay về danh sách
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Categories Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th width="100">Mã danh mục</th>
                        <th>Tên danh mục</th>
                        <th>Mô tả</th>
                        <th width="120">Số món ăn</th>
                        <th width="150">Hành động</th>
                    </tr>
                </thead>
                <tbody id="categoryTableBody">
                    <tr>
                        <td colspan="5" class="text-center">Đang tải...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Category Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="categoryModalLabel">Thêm danh mục mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="categoryForm">
                    <input type="hidden" id="categoryId">

                    <div class="mb-3">
                        <label for="categoryName" class="form-label">Tên danh mục <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="categoryName" required placeholder="Nhập tên danh mục">
                    </div>

                    <div class="mb-3">
                        <label for="categoryDescription" class="form-label">Mô tả</label>
                        <textarea class="form-control" id="categoryDescription" rows="3" placeholder="Nhập mô tả danh mục (tùy chọn)"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" id="saveCategoryButton">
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
                <p>Bạn có chắc chắn muốn xóa danh mục này?</p>
                <p class="text-warning small">
                    <i class="fas fa-exclamation-triangle"></i>
                    Lưu ý: Tất cả món ăn thuộc danh mục này sẽ cần được chuyển sang danh mục khác.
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