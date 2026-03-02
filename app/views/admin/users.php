<?php
/**
 * Users Management View
 */
$title = 'Quản lý Tài Khoản - QR Ordering System';
$currentPage = 'users';
$additionalCSS = ['/Quanly/public/css/css/user.css'];
$additionalJS = ['/Quanly/public/js/user.js'];

ob_start();
?>

<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-users"></i> Quản lý Tài Khoản</h1>
        <p class="text-muted">Thêm, chỉnh sửa và quản lý tài khoản hệ thống</p>
    </div>
    <div class="col-auto">
        <button class="btn btn-primary" onclick="resetUserModal('add'); bootstrap.Modal.getOrCreateInstance(document.getElementById('userModal')).show();">
            <i class="fas fa-user-plus"></i> Thêm tài khoản
        </button>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="searchUser" class="form-label">Tìm kiếm</label>
                <input type="text" class="form-control" id="searchUser" placeholder="Nhập tên đăng nhập" onkeyup="searchUser()">
            </div>
            <div class="col-md-4">
                <label for="roleFilter" class="form-label">Lọc theo vai trò</label>
                <select class="form-select" id="roleFilter" onchange="filterByRole()">
                    <option value="">Tất cả</option>
                    <option value="Quản lý">Quản lý</option>
                    <option value="Nhân viên">Nhân viên</option>
                </select>
            </div>
            <div class="col-md-4 text-md-end">
                <button class="btn btn-outline-secondary mt-3 mt-md-0" onclick="loadUsers()">
                    <i class="fas fa-sync"></i> Tải lại
                </button>
            </div>
            <div class="col-12 text-md-end">
                <button class="btn btn-outline-secondary mt-2" id="resetUserFiltersButton">
                    <i class="fas fa-arrow-left me-2"></i>Quay về danh sách
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Tên đăng nhập</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        <th width="150">Hành động</th>
                    </tr>
                </thead>
                <tbody id="userTableBody">
                    <tr>
                        <td colspan="4" class="text-center">Đang tải dữ liệu...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- User Modal -->
<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalLabel">Thêm Tài Khoản</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="userForm" novalidate>
                    <input type="hidden" id="userEditRowIndex">
                    <div class="mb-3">
                        <label for="userName" class="form-label">Tên đăng nhập <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="userName" required>
                    </div>
                    <div class="mb-3">
                        <label for="userPassword" class="form-label">Mật khẩu <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="userPassword" minlength="6">
                        <div id="passwordHelp" class="form-text">Mật khẩu phải có ít nhất 6 ký tự</div>
                    </div>
                    <div class="mb-3">
                        <label for="userRole" class="form-label">Vai trò</label>
                        <select class="form-select" id="userRole">
                            <option value="Quản lý">Quản lý</option>
                            <option value="Nhân viên">Nhân viên</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="userStatus" class="form-label">Trạng thái</label>
                        <select class="form-select" id="userStatus">
                            <option value="Mở">Mở</option>
                            <option value="Khóa">Khóa</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" id="saveUserBtn" onclick="saveUser()">
                    <i class="fas fa-save"></i> Lưu
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteUserModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Xác nhận xóa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Bạn có chắc chắn muốn xóa tài khoản này?</p>
                <p class="text-warning small">
                    <i class="fas fa-exclamation-triangle"></i>
                    Lưu ý: Hành động này không thể hoàn tác.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteUserButton">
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
