// Categories management front-end logic
(() => {
    'use strict';

    const elements = {};
    let categories = [];
    let deleteTargetId = null;

    document.addEventListener('DOMContentLoaded', () => {
        if (!isCategoriesPage()) {
            return;
        }

        cacheElements();
        bindEvents();
        initialize();
    });

    function isCategoriesPage() {
        const path = window.location.pathname.toLowerCase();
        return path.includes('/admin/categories');
    }

    function cacheElements() {
        elements.tableBody = document.getElementById('categoryTableBody');
        elements.searchInput = document.getElementById('searchInput');
        elements.searchButton = document.getElementById('searchButton');
        elements.resetFiltersButton = document.getElementById('resetFiltersButton');
        elements.openModalButton = document.getElementById('openCategoryModalButton');
        elements.saveButton = document.getElementById('saveCategoryButton');
        elements.modal = document.getElementById('categoryModal');
        elements.deleteModal = document.getElementById('deleteModal');
        elements.modalTitle = document.getElementById('categoryModalLabel');
        elements.categoryForm = document.getElementById('categoryForm');
        elements.categoryId = document.getElementById('categoryId');
        elements.categoryName = document.getElementById('categoryName');
        elements.categoryDescription = document.getElementById('categoryDescription');
        elements.confirmDeleteButton = document.getElementById('confirmDeleteButton');
    }

    function bindEvents() {
        elements.searchButton?.addEventListener('click', applyFilters);
        elements.searchInput?.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                applyFilters();
            }
        });
        elements.openModalButton?.addEventListener('click', () => openModal());
        elements.saveButton?.addEventListener('click', handleSave);
        elements.resetFiltersButton?.addEventListener('click', resetFilters);
        elements.confirmDeleteButton?.addEventListener('click', confirmDelete);
    }

    function resetFilters() {
        if (elements.searchInput) {
            elements.searchInput.value = '';
        }
        renderCategoriesTable(categories);
    }

    function initialize() {
        loadCategories().catch(error => {
            console.error('Initialization error', error);
            notifyError('Không thể tải danh sách danh mục');
        });
    }

    async function loadCategories() {
        setLoadingState(true);

        try {
            const response = await APIClient.get(API.CATEGORIES.LIST);
            categories = response?.data || [];
            renderCategoriesTable(categories);
        } catch (error) {
            console.error('Failed to load categories', error);
            notifyError('Không thể tải danh sách danh mục');
            renderErrorState();
        } finally {
            setLoadingState(false);
        }
    }

    function renderCategoriesTable(items) {
        if (!elements.tableBody) {
            return;
        }

        if (!items.length) {
            elements.tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center empty-state">
                        <i class="fas fa-list-ul"></i>
                        <h4>Chưa có danh mục nào</h4>
                        <p>Nhấn "Thêm danh mục mới" để bắt đầu</p>
                    </td>
                </tr>
            `;
            return;
        }

        const rows = items.map(item => `
            <tr class="fade-in-up" data-id="${item.id}">
                <td>
                    <span class="badge bg-primary">#${item.id}</span>
                </td>
                <td>
                    <div class="category-name">${escapeHtml(item.name || '')}</div>
                </td>
                <td>
                    <div class="category-description ${!item.description ? 'empty' : ''}">
                        ${escapeHtml(item.description || 'Chưa có mô tả')}
                    </div>
                </td>
                <td>
                    <span class="menu-count-badge ${(item.menu_count || 0) === 0 ? 'zero' : ''}">
                        ${item.menu_count || 0} món
                    </span>
                </td>
                <td>
                    <div class="category-actions">
                        <button class="btn btn-sm btn-edit" data-action="edit" data-id="${item.id}" title="Sửa danh mục">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-delete" data-action="delete" data-id="${item.id}" title="Xóa danh mục">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');

        elements.tableBody.innerHTML = rows;
        bindTableActions();
    }

    function renderErrorState() {
        if (!elements.tableBody) return;

        elements.tableBody.innerHTML = `
            <tr>
                <td colspan="5" class="text-center empty-state">
                    <i class="fas fa-exclamation-triangle text-warning"></i>
                    <h4>Không thể tải dữ liệu</h4>
                    <p>Vui lòng thử lại sau</p>
                    <button class="btn btn-primary" onclick="location.reload()">
                        <i class="fas fa-redo"></i> Thử lại
                    </button>
                </td>
            </tr>
        `;
    }

    function bindTableActions() {
        elements.tableBody?.querySelectorAll('button[data-action="edit"]').forEach(button => {
            button.addEventListener('click', () => openModal(button.dataset.id));
        });

        elements.tableBody?.querySelectorAll('button[data-action="delete"]').forEach(button => {
            button.addEventListener('click', () => handleDelete(button.dataset.id));
        });
    }

    function setLoadingState(isLoading) {
        if (!elements.tableBody) {
            return;
        }

        if (isLoading) {
            elements.tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center">
                        <div class="loading-spinner"></div>
                        <div class="mt-2">Đang tải...</div>
                    </td>
                </tr>
            `;
        }
    }

    function applyFilters() {
        const keyword = (elements.searchInput?.value || '').toLowerCase().trim();

        if (!keyword) {
            renderCategoriesTable(categories);
            return;
        }

        const filtered = categories.filter(item => {
            const matchesName = item.name?.toLowerCase().includes(keyword);
            const matchesDescription = item.description?.toLowerCase().includes(keyword);
            return matchesName || matchesDescription;
        });

        renderCategoriesTable(filtered);
    }

    function openModal(id = null) {
        resetForm();

        if (elements.modalTitle) {
            elements.modalTitle.textContent = id ? 'Cập nhật danh mục' : 'Thêm danh mục mới';
        }

        if (id) {
            loadCategory(id);
            return;
        }

        showModal();
    }

    async function loadCategory(id) {
        try {
            const response = await APIClient.get(API.CATEGORIES.SHOW(id));
            populateForm(response?.data);
            showModal();
        } catch (error) {
            console.error('Failed to load category', error);
            notifyError('Không thể tải thông tin danh mục');
        }
    }

    function populateForm(item) {
        if (!item) {
            return;
        }

        elements.categoryId.value = item.id;
        elements.categoryName.value = item.name || '';
        elements.categoryDescription.value = item.description || '';
    }

    function resetForm() {
        elements.categoryForm?.reset();
        if (elements.categoryId) {
            elements.categoryId.value = '';
        }
    }

    async function handleSave() {
        const payload = collectFormData();
        if (!payload) {
            return;
        }

        const id = elements.categoryId?.value;

        try {
            const response = id
                ? await APIClient.put(API.CATEGORIES.UPDATE(id), payload)
                : await APIClient.post(API.CATEGORIES.CREATE, payload);

            notifySuccess(response.message || 'Thao tác thành công');
            bootstrap.Modal.getOrCreateInstance(elements.modal)?.hide();
            await loadCategories();
        } catch (error) {
            console.error('Failed to save category', error);
            notifyError(error.message || 'Không thể lưu danh mục');
        }
    }

    function collectFormData() {
        const name = elements.categoryName?.value.trim();
        const description = elements.categoryDescription?.value.trim();

        if (!name) {
            notifyValidation('Vui lòng nhập tên danh mục');
            elements.categoryName?.focus();
            return null;
        }

        if (name.length < 2) {
            notifyValidation('Tên danh mục phải có ít nhất 2 ký tự');
            elements.categoryName?.focus();
            return null;
        }

        if (name.length > 50) {
            notifyValidation('Tên danh mục không được vượt quá 50 ký tự');
            elements.categoryName?.focus();
            return null;
        }

        if (description && description.length > 100) {
            notifyValidation('Mô tả không được vượt quá 100 ký tự');
            elements.categoryDescription?.focus();
            return null;
        }

        return {
            name: name,
            description: description || ''
        };
    }

    function handleDelete(id) {
        if (!id) {
            return;
        }

        deleteTargetId = id;
        
        // Find category to show in confirmation
        const category = categories.find(c => c.id == id);
        const categoryName = category ? category.name : 'danh mục này';
        
        // Update confirmation modal content
        const modalBody = elements.deleteModal?.querySelector('.modal-body p:first-child');
        if (modalBody) {
            modalBody.textContent = `Bạn có chắc chắn muốn xóa danh mục "${categoryName}"?`;
        }

        bootstrap.Modal.getOrCreateInstance(elements.deleteModal)?.show();
    }

    async function confirmDelete() {
        if (!deleteTargetId) {
            return;
        }

        try {
            const response = await APIClient.delete(API.CATEGORIES.DELETE(deleteTargetId));
            notifySuccess(response.message || 'Đã xóa danh mục');
            bootstrap.Modal.getOrCreateInstance(elements.deleteModal)?.hide();
            await loadCategories();
        } catch (error) {
            console.error('Failed to delete category', error);
            notifyError(error.message || 'Không thể xóa danh mục');
        } finally {
            deleteTargetId = null;
        }
    }

    function notifyValidation(message) {
        if (typeof showToast === 'function') {
            showToast(message, 'error');
        } else {
            alert(message);
        }
    }

    function notifyError(message) {
        if (typeof showToast === 'function') {
            showToast(message, 'error');
        } else {
            console.error(message);
        }
    }

    function notifySuccess(message) {
        if (typeof showToast === 'function') {
            showToast(message, 'success');
        } else {
            console.log(message);
        }
    }

    function showModal() {
        bootstrap.Modal.getOrCreateInstance(elements.modal).show();
    }

    function escapeHtml(value) {
        return (value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Toast notification function for categories page
    window.showToast = function(message, type = 'success') {
        // Remove existing toasts
        const existingToasts = document.querySelectorAll('.toast-notification');
        existingToasts.forEach(toast => toast.remove());
        
        const toast = document.createElement('div');
        toast.className = `toast-notification alert alert-${type === 'error' ? 'danger' : 'success'}`;
        toast.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s ease;
        `;
        
        const icon = type === 'error' ? 'fas fa-exclamation-circle' : 'fas fa-check-circle';
        toast.innerHTML = `
            <i class="${icon} me-2"></i>${message}
            <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
        `;
        
        document.body.appendChild(toast);
        
        // Animate in
        setTimeout(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateY(0)';
        }, 10);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(20px)';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    };
})();