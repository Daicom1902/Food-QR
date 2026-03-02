// Global variables
let deleteTargetButton = null;

// Auto-initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    const path = window.location.pathname;
    if (path.includes('/admin/users')) {
        console.log('Users page detected, loading data...');
        document.getElementById('resetUserFiltersButton')?.addEventListener('click', resetUserFilters);
        document.getElementById('confirmDeleteUserButton')?.addEventListener('click', confirmDeleteUser);
        loadUsers();
    }
});

function filterByRole() {
    const role = document.getElementById('roleFilter').value;
    const rows = document.getElementById('userTableBody').getElementsByTagName('tr');
    for (let row of rows) {
        const rowRole = row.cells[1].textContent;
        row.style.display = role === '' || rowRole === role ? '' : 'none';
    }
}

async function loadUsers() {
    console.log('Loading users...');
    showLoader();
    try {
        const data = await APIClient.get(API.USERS.LIST);
        hideLoader();

        if (!data || data.status !== 'success') {
            throw new Error(data && data.message ? data.message : 'Không thể tải danh sách người dùng');
        }

        const tableBody = document.getElementById('userTableBody');
        if (!tableBody) return;

        tableBody.innerHTML = '';
        data.data.forEach(user => {
            const statusValue = (user.status || 'Mở').toString().trim();
            const normalized = statusValue.normalize('NFC');
            const isOpen = normalized === 'Mở' || normalized === 'MỞ' || normalized.toLowerCase() === 'mở';
            const statusText = isOpen ? 'Mở' : 'Khóa';
            const statusClass = isOpen ? 'success' : 'secondary';

            tableBody.innerHTML += `
                <tr data-id="${user.id}">
                    <td>${user.name}</td>
                    <td>${user.role}</td>
                    <td><span class="badge bg-${statusClass}">${statusText}</span></td>
                    <td>
                        <div class="user-actions">
                            <button class="btn btn-sm btn-edit" onclick="editUser(this)" title="Sửa tài khoản">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-delete" onclick="deleteUser(this)" title="Xóa tài khoản">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>`;
        });
    } catch (err) {
        hideLoader();
        console.error('Failed to load users:', err);
        if (typeof showToast === 'function') showToast(err.message || 'Không thể tải danh sách người dùng', 'error');
    }
}

function resetUserModal(mode) {
    const modal = document.getElementById('userModal');
    const title = document.getElementById('userModalLabel');
    const btn = document.getElementById('saveUserBtn');
    const passwordField = document.getElementById('userPassword');
    const passwordHelp = document.getElementById('passwordHelp');
    
    document.getElementById('userForm').reset();
    document.getElementById('userEditRowIndex').value = '';
    title.textContent = mode === 'add' ? 'Thêm Người Dùng' : 'Sửa Người Dùng';
    btn.textContent = mode === 'add' ? 'Thêm' : 'Lưu';

    // Xử lý trường mật khẩu
    if (mode === 'add') {
        passwordField.required = true;
        passwordField.placeholder = "Nhập mật khẩu";
        passwordHelp.textContent = "Mật khẩu phải có ít nhất 6 ký tự";
        passwordHelp.className = "form-text";
    } else {
        passwordField.required = false;
        passwordField.placeholder = "Để trống nếu không đổi";
        passwordHelp.textContent = "Để trống nếu không muốn thay đổi mật khẩu";
        passwordHelp.className = "form-text text-muted";
    }
}

function editUser(button) {
    const row = button.closest('tr');
    const id = row.dataset.id;
    const name = row.cells[0].textContent;
    const role = row.cells[1].textContent;
    const statusText = row.cells[2].querySelector('.badge').textContent.trim();
    
    // Map từ hiển thị sang giá trị select option
    const status = statusText === 'Mở' ? 'Mở' : 'Khóa';

    resetUserModal('edit');
    document.getElementById('userEditRowIndex').value = id;
    document.getElementById('userName').value = name;
    document.getElementById('userRole').value = role;
    document.getElementById('userStatus').value = status;
    document.getElementById('userPassword').value = '';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('userModal')).show();
}

function validatePassword(password, isNewUser = false) {
    if (isNewUser && password.length < 6) {
        return 'Mật khẩu phải có ít nhất 6 ký tự';
    }
    if (password && password.length < 6) {
        return 'Mật khẩu phải có ít nhất 6 ký tự';
    }
    return null;
}

function saveUser() {
    const id = document.getElementById('userEditRowIndex').value;
    const name = document.getElementById('userName').value.trim();
    const role = document.getElementById('userRole').value;
    const status = document.getElementById('userStatus').value;
    const password = document.getElementById('userPassword').value;

    // Validate dữ liệu
    if (!name) {
        showToast('Vui lòng nhập tên đăng nhập', 'error');
        return;
    }

    // Validate mật khẩu
    const isNewUser = !id;
    const passwordError = validatePassword(password, isNewUser);
    if (passwordError) {
        showToast(passwordError, 'error');
        return;
    }

    showLoader();
    const payload = {
        name,
        role,
        status
    };

    if (password) {
        payload.password = password;
    }

    const request = id
        ? APIClient.put(API.USERS.UPDATE(id), payload)
        : APIClient.post(API.USERS.CREATE, payload);

    request
        .then(data => {
            hideLoader();
            showToast(data.message, data.status);
            if (data.status === 'success') {
                const modalInstance = bootstrap.Modal.getInstance(document.getElementById('userModal'));
                if (modalInstance) modalInstance.hide();
                setTimeout(loadUsers, 100);
            }
        })
        .catch(err => {
            hideLoader();
            console.error('Failed to save user:', err);
            const msg = err && err.message ? err.message : 'Lỗi máy chủ';
            if (typeof showToast === 'function') showToast(msg, 'error');
        });
}

function deleteUser(button) {
    deleteTargetButton = button;
    
    // Get user name for confirmation
    const userName = button.closest('tr').cells[0].textContent;
    
    // Update confirmation modal content
    const modal = document.getElementById('deleteUserModal');
    const modalBody = modal?.querySelector('.modal-body p:first-child');
    if (modalBody) {
        modalBody.textContent = `Bạn có chắc chắn muốn xóa tài khoản "${userName}"?`;
    }

    bootstrap.Modal.getOrCreateInstance(modal)?.show();
}

function confirmDeleteUser() {
    if (!deleteTargetButton) {
        return;
    }

    const id = deleteTargetButton.closest('tr').dataset.id;
    showLoader();
    
    APIClient.delete(API.USERS.DELETE(id))
        .then(data => {
            hideLoader();
            showToast(data.message, data.status);
            if (data.status === 'success') {
                loadUsers();
            }
            bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteUserModal'))?.hide();
        })
        .catch(err => {
            hideLoader();
            console.error('Failed to delete user:', err);
            const msg = err && err.message ? err.message : 'Lỗi khi xóa người dùng';
            if (typeof showToast === 'function') showToast(msg, 'error');
        })
        .finally(() => {
            deleteTargetButton = null;
        });
}

function searchUser() {
    const search = document.getElementById('searchUser').value.toLowerCase();
    const rows = document.getElementById('userTableBody').getElementsByTagName('tr');
    for (let row of rows) {
        const name = row.cells[0].textContent.toLowerCase();
        row.style.display = name.includes(search) ? '' : 'none';
    }
}

function resetUserFilters() {
    const searchInput = document.getElementById('searchUser');
    const roleSelect = document.getElementById('roleFilter');
    if (searchInput) {
        searchInput.value = '';
    }
    if (roleSelect) {
        roleSelect.value = '';
    }
    loadUsers();
}