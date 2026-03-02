// Menu management front-end logic
(() => {
    'use strict';

    const elements = {};
    const STATUS_LABELS = {
        'Còn món': 'Còn món',
        'Hết món': 'Hết món',
        'Ngừng kinh doanh': 'Ngừng kinh doanh'
    };
    const STATUS_CLASSES = {
        'Còn món': 'bg-success',
        'Hết món': 'bg-warning text-dark',
        'Ngừng kinh doanh': 'bg-secondary'
    };
    const STATUS_ICONS = {
        'Còn món': 'fa-circle-check',
        'Hết món': 'fa-circle-exclamation',
        'Ngừng kinh doanh': 'fa-circle-xmark'
    };

    let categoryOptions = [];
    let menuItems = [];
    let previewObjectUrl = null;
    let deleteTargetId = null;

    document.addEventListener('DOMContentLoaded', () => {
        if (!isMenuPage()) {
            return;
        }

        cacheElements();
        bindEvents();
        initialize();
    });

    function isMenuPage() {
        const path = window.location.pathname.toLowerCase();
        return path.includes('/admin/menu');
    }

    function cacheElements() {
        elements.tableBody = document.getElementById('menuTableBody');
        elements.searchInput = document.getElementById('searchInput');
        elements.categoryFilter = document.getElementById('categoryFilter');
        elements.statusFilter = document.getElementById('statusFilter');
        elements.searchButton = document.getElementById('searchButton');
        elements.resetFiltersButton = document.getElementById('resetFiltersButton');
        elements.openModalButton = document.getElementById('openMenuModalButton');
        elements.saveButton = document.getElementById('saveMenuButton');
        elements.modal = document.getElementById('menuModal');
        elements.deleteModal = document.getElementById('deleteModal');
        elements.modalTitle = document.getElementById('menuModalLabel');
        elements.menuForm = document.getElementById('menuForm');
        elements.menuId = document.getElementById('menuId');
        elements.menuName = document.getElementById('menuName');
        elements.menuCategory = document.getElementById('menuCategory');
        elements.menuPrice = document.getElementById('menuPrice');
        elements.menuImage = document.getElementById('menuImage');
        elements.menuImageFile = document.getElementById('menuImageFile');
        elements.menuStatus = document.getElementById('menuStatus');
        elements.imagePreview = document.getElementById('menuImagePreview');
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
        elements.categoryFilter?.addEventListener('change', applyFilters);
        elements.statusFilter?.addEventListener('change', applyFilters);
        elements.openModalButton?.addEventListener('click', () => openModal());
        elements.saveButton?.addEventListener('click', handleSave);
        elements.resetFiltersButton?.addEventListener('click', resetFilters);
        elements.confirmDeleteButton?.addEventListener('click', confirmDelete);
        elements.menuImage?.addEventListener('input', () => {
            if (!elements.menuImageFile?.files?.length) {
                handleImagePreview();
            }
        });
        elements.menuImageFile?.addEventListener('change', handleImagePreview);
    }

    function resetFilters() {
        if (elements.searchInput) {
            elements.searchInput.value = '';
        }
        if (elements.categoryFilter) {
            elements.categoryFilter.value = '';
        }
        if (elements.statusFilter) {
            elements.statusFilter.value = '';
        }

        renderMenuTable(menuItems);
    }

    function initialize() {
        Promise.all([loadCategories(), loadStatuses(), loadMenuItems()]).catch(error => {
            console.error('Initialization error', error);
        });
    }

    async function loadCategories() {
        try {
            const response = await APIClient.get(API.CATEGORIES.LIST);
            categoryOptions = response?.data || [];
            renderCategoryOptions();
        } catch (error) {
            console.error('Failed to load categories', error);
            notifyError('Không thể tải danh mục');
        }
    }

    async function loadStatuses() {
        // Always use predefined statuses to ensure consistency
        const statusOptions = ['Còn món', 'Hết món', 'Ngừng kinh doanh'];
        renderStatusOptions(statusOptions);
    }

    function renderCategoryOptions() {
        if (!elements.menuCategory || !elements.categoryFilter) {
            return;
        }

        const optionMarkup = categoryOptions
            .map(category => `<option value="${category.id}">${escapeHtml(category.name || '')}</option>`)
            .join('');

        elements.menuCategory.innerHTML = '<option value="">-- Chọn danh mục --</option>' + optionMarkup;
        elements.categoryFilter.innerHTML = '<option value="">Tất cả danh mục</option>' + optionMarkup;
    }

    function renderStatusOptions(statusOptions) {
        if (!elements.statusFilter || !elements.menuStatus) {
            return;
        }

        const optionMarkup = statusOptions
            .map(status => `<option value="${escapeHtml(status)}">${escapeHtml(status)}</option>`)
            .join('');

        elements.statusFilter.innerHTML = '<option value="">Tất cả trạng thái</option>' + optionMarkup;
        elements.menuStatus.innerHTML = optionMarkup;
    }

    async function loadMenuItems() {
        setLoadingState(true);

        try {
            const response = await APIClient.get(API.MENU.LIST);
            menuItems = response?.data || [];
            renderMenuTable(menuItems);
        } catch (error) {
            console.error('Failed to load menu items', error);
            notifyError('Không thể tải danh sách món');
        } finally {
            setLoadingState(false);
        }
    }

    function renderMenuTable(items) {
        if (!elements.tableBody) {
            return;
        }

        if (!items.length) {
            elements.tableBody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center text-muted">Không có món nào</td>
                </tr>
            `;
            return;
        }

        const rows = items.map(item => `
            <tr data-id="${item.id}">
                <td>${renderImageCell(item)}</td>
                <td>${escapeHtml(item.name || '')}</td>
                <td>${escapeHtml(item.category || '')}</td>
                <td>${formatCurrency(item.price)}</td>
                <td>${renderStatusBadge(item.status)}</td>
                <td>
                    <div class="menu-actions">
                        <button class="btn btn-sm btn-edit" data-action="edit" data-id="${item.id}" title="Sửa món ăn">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-delete" data-action="delete" data-id="${item.id}" title="Xóa món ăn">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');

        elements.tableBody.innerHTML = rows;
        bindTableActions();
    }

    function bindTableActions() {
        elements.tableBody?.querySelectorAll('button[data-action="edit"]').forEach(button => {
            button.addEventListener('click', () => openModal(button.dataset.id));
        });

        elements.tableBody?.querySelectorAll('button[data-action="delete"]').forEach(button => {
            button.addEventListener('click', () => handleDelete(button.dataset.id));
        });
    }

    function renderImageCell(item) {
        const url = (item?.image || '').trim();
        const alt = escapeHtml(item?.name || '');

        if (!url) {
            return '<div class="menu-img-placeholder"><i class="fas fa-image"></i></div>';
        }

        return `
            <div class="menu-img-wrapper">
                <img src="${url}" alt="${alt}" class="menu-img" onerror="this.classList.add('d-none');this.nextElementSibling.classList.remove('d-none');">
                <div class="menu-img-placeholder d-none"><i class="fas fa-image"></i></div>
            </div>
        `;
    }

    function renderStatusBadge(status) {
        // Normalize status - handle both old and new status values
        let normalized = status;
        if (status === 'Ngừng bán') {
            normalized = 'Ngừng kinh doanh';
        }
        
        // Default to 'Còn món' if status not found
        if (!STATUS_LABELS[normalized]) {
            normalized = 'Còn món';
        }
        
        const label = STATUS_LABELS[normalized];
        const cssClass = STATUS_CLASSES[normalized];
        const icon = STATUS_ICONS[normalized];

        return `<span class="badge ${cssClass}"><i class="fa-solid ${icon} me-1"></i>${label}</span>`;
    }

    function formatCurrency(value) {
        return Number(value || 0).toLocaleString('vi-VN') + ' ₫';
    }

    function setLoadingState(isLoading) {
        if (!elements.tableBody) {
            return;
        }

        if (isLoading) {
            elements.tableBody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center">Đang tải...</td>
                </tr>
            `;
        }
    }

    function applyFilters() {
        const keyword = (elements.searchInput?.value || '').toLowerCase().trim();
        const categoryId = elements.categoryFilter?.value || '';
        const status = elements.statusFilter?.value || '';

        const filtered = menuItems.filter(item => {
            const matchesKeyword = !keyword || item.name?.toLowerCase().includes(keyword);
            const matchesCategory = !categoryId || String(item.category_id) === categoryId;
            const matchesStatus = !status || item.status === status;
            return matchesKeyword && matchesCategory && matchesStatus;
        });

        renderMenuTable(filtered);
    }

    function openModal(id = null) {
        resetForm();

        if (elements.modalTitle) {
            elements.modalTitle.textContent = id ? 'Cập nhật món ăn' : 'Thêm món mới';
        }

        if (id) {
            loadMenuItem(id);
            return;
        }

        showModal();
    }

    async function loadMenuItem(id) {
        try {
            const response = await APIClient.get(API.MENU.SHOW(id));
            populateForm(response?.data);
            showModal();
        } catch (error) {
            console.error('Failed to load menu item', error);
            notifyError('Không thể tải thông tin món ăn');
        }
    }

    function populateForm(item) {
        if (!item) {
            return;
        }

        elements.menuId.value = item.id;
        elements.menuName.value = item.name || '';
        elements.menuCategory.value = String(item.category_id ?? '');
        elements.menuPrice.value = Number(item.price || 0);
        
        // Normalize status for form - handle legacy status values
        let status = item.status || 'Còn món';
        if (status === 'Ngừng bán') {
            status = 'Ngừng kinh doanh';
        }
        elements.menuStatus.value = status;
        
        elements.menuImage.value = item.image || '';
        if (elements.menuImageFile) {
            elements.menuImageFile.value = '';
        }

        handleImagePreview();
    }

    function resetForm() {
        elements.menuForm?.reset();
        if (elements.menuId) {
            elements.menuId.value = '';
        }
        if (elements.menuImageFile) {
            elements.menuImageFile.value = '';
        }
        if (elements.imagePreview) {
            if (previewObjectUrl) {
                URL.revokeObjectURL(previewObjectUrl);
                previewObjectUrl = null;
            }
            elements.imagePreview.classList.add('d-none');
            elements.imagePreview.removeAttribute('src');
        }
    }

    async function handleSave() {
        const payload = collectFormData();
        if (!payload) {
            return;
        }

        const id = elements.menuId?.value;

        try {
            const response = id
                ? await APIClient.put(API.MENU.UPDATE(id), payload)
                : await APIClient.post(API.MENU.CREATE, payload);

            notifySuccess(response.message || 'Thao tác thành công');
            bootstrap.Modal.getOrCreateInstance(elements.modal)?.hide();
            await loadMenuItems();
        } catch (error) {
            console.error('Failed to save menu item', error);
            notifyError(error.message || 'Không thể lưu món ăn');
        }
    }

    function collectFormData() {
        const name = elements.menuName?.value.trim();
        const categoryId = elements.menuCategory?.value;
        const priceInput = elements.menuPrice?.value;
        const price = Number(priceInput);
        const status = elements.menuStatus?.value || 'Còn món';
        const image = elements.menuImage?.value.trim();
        const file = elements.menuImageFile?.files?.[0] || null;

        if (!name) {
            notifyValidation('Vui lòng nhập tên món ăn');
            elements.menuName?.focus();
            return null;
        }

        if (!categoryId) {
            notifyValidation('Vui lòng chọn danh mục');
            elements.menuCategory?.focus();
            return null;
        }

        if (!priceInput || priceInput.trim() === '') {
            notifyValidation('Vui lòng nhập giá món ăn');
            elements.menuPrice?.focus();
            return null;
        }

        if (Number.isNaN(price) || price <= 0) {
            notifyValidation('Giá món ăn phải lớn hơn 0');
            elements.menuPrice?.focus();
            return null;
        }

        const formData = new FormData();
        formData.append('name', name);
        formData.append('category_id', Number(categoryId));
        formData.append('price', price);
        formData.append('status', status);

        if (image) {
            formData.append('image', image);
        }

        if (file) {
            formData.append('image_file', file);
        }

        return formData;
    }

    function handleDelete(id) {
        if (!id) {
            return;
        }

        deleteTargetId = id;
        
        // Find menu item to show in confirmation
        const menuItem = menuItems.find(item => item.id == id);
        const itemName = menuItem ? menuItem.name : 'món ăn này';
        
        // Update confirmation modal content
        const modalBody = elements.deleteModal?.querySelector('.modal-body p:first-child');
        if (modalBody) {
            modalBody.textContent = `Bạn có chắc chắn muốn xóa món "${itemName}"?`;
        }

        bootstrap.Modal.getOrCreateInstance(elements.deleteModal)?.show();
    }

    async function confirmDelete() {
        if (!deleteTargetId) {
            return;
        }

        try {
            const response = await APIClient.delete(API.MENU.DELETE(deleteTargetId));
            notifySuccess(response.message || 'Đã xóa món ăn');
            bootstrap.Modal.getOrCreateInstance(elements.deleteModal)?.hide();
            await loadMenuItems();
        } catch (error) {
            console.error('Failed to delete menu item', error);
            notifyError(error.message || 'Không thể xóa món ăn');
        } finally {
            deleteTargetId = null;
        }
    }

    function handleImagePreview() {
        if (!elements.imagePreview) {
            return;
        }

        if (previewObjectUrl) {
            URL.revokeObjectURL(previewObjectUrl);
            previewObjectUrl = null;
        }

        const file = elements.menuImageFile?.files?.[0];
        if (file) {
            previewObjectUrl = URL.createObjectURL(file);
            elements.imagePreview.src = previewObjectUrl;
            elements.imagePreview.classList.remove('d-none');
            return;
        }

        const url = (elements.menuImage?.value || '').trim();
        if (!url) {
            elements.imagePreview.classList.add('d-none');
            elements.imagePreview.removeAttribute('src');
            return;
        }

        elements.imagePreview.src = url;
        elements.imagePreview.classList.remove('d-none');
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
})();