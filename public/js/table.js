// API_URL đã được định nghĩa trong dashboard.js
const TABLE_API = window.API?.TABLES;
const TABLE_ENDPOINTS = {
    LIST: TABLE_API?.LIST || (window.API_BASE_URL + 'tables'),
    CREATE: TABLE_API?.CREATE || (window.API_BASE_URL + 'tables'),
    UPDATE: (id) => (TABLE_API?.UPDATE ? TABLE_API.UPDATE(id) : `${window.API_BASE_URL}tables/${id}`),
    DELETE: (id) => (TABLE_API?.DELETE ? TABLE_API.DELETE(id) : `${window.API_BASE_URL}tables/${id}`)
};
const SETTINGS_ENDPOINT = window.API?.SETTINGS?.GET || '/Quanly/public/api/restaurant_settings.php';
const QR_BASE_URL = `${window.location.origin}/Quanly/public/customer/menu`;

// Global variables
let deleteTargetButton = null;

// Định nghĩa resetTableModal trước để tránh lỗi reference
function resetTableModal(mode) {
    const modal = document.getElementById('tableModal');
    const title = document.getElementById('tableModalLabel');
    const btn = document.getElementById('saveTableBtn');
    const tableNumberInput = document.getElementById('tableNumber');
    const tableNumberGroup = document.getElementById('tableNumberGroup');
    const tableStatusGroup = document.getElementById('tableStatusGroup');

    document.getElementById('tableForm').reset();
    document.getElementById('tableEditRowIndex').value = '';
    
    if (mode === 'add') {
        title.textContent = 'Thêm Bàn Mới';
        btn.textContent = 'Thêm Bàn';
        tableNumberGroup.style.display = 'none';
        tableStatusGroup.style.display = 'none';
        document.getElementById('tableCapacity').placeholder = 'Nhập số người';
    } else {
        title.textContent = 'Chỉnh Sửa Sức Chứa Bàn';
        btn.textContent = 'Lưu Thay Đổi';
        tableNumberGroup.style.display = 'block';
        tableStatusGroup.style.display = 'block';
        document.getElementById('tableCapacity').placeholder = 'Số người tối đa';
    }
    
    if (tableNumberInput) tableNumberInput.classList.remove('is-invalid');
}

document.addEventListener('DOMContentLoaded', function() {
    if (!document.getElementById('tableTableBody')) {
        return;
    }

    const resetBtn = document.getElementById('resetTableFiltersButton');
    if (resetBtn) {
        resetBtn.addEventListener('click', resetTableFilters);
    }
    
    const confirmDeleteBtn = document.getElementById('confirmDeleteTableButton');
    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener('click', confirmDeleteTable);
    }
    loadTables();
});

function filterByStatus() {
    const status = document.getElementById('statusFilter').value;
    const rows = document.getElementById('tableTableBody').getElementsByTagName('tr');
    for (let row of rows) {
        const badge = row.querySelector('.badge');
        if (!badge) {
            continue;
        }
        const rowStatus = badge.textContent;
        row.style.display = status === '' || rowStatus === status ? '' : 'none';
    }
}

async function loadTables() {
    const tableBody = document.getElementById('tableTableBody');
    if (!tableBody) {
        return;
    }

    showLoader();
    try {
        const response = await APIClient.get(TABLE_ENDPOINTS.LIST);
        if (response.status !== 'success') {
            throw new Error(response.message || 'Không thể tải dữ liệu bàn');
        }

        const tables = response.data || [];
        if (!tables.length) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">Chưa có bàn nào.</td>
                </tr>`;
        } else {
            tableBody.innerHTML = tables.map(table => {
                const statusText = table.trangthai || 'trống';
                const badgeClass = statusText === 'đang sử dụng' ? 'success' : 'secondary';
                const qrUrl = `${QR_BASE_URL}?table=${encodeURIComponent(table.soban || '')}`;
                const isInUse = statusText === 'đang sử dụng';
                const isViewOnly = window.TABLE_VIEW_ONLY === true;
                
                // Tạo buttons dựa trên trạng thái và quyền
                let actionButtons = '';
                if (isViewOnly) {
                    actionButtons = `<span class="text-muted small">Chỉ xem</span>`;
                } else if (isInUse) {
                    actionButtons = `<span class="text-muted small">Đang sử dụng</span>`;
                } else {
                    actionButtons = `<div class="table-actions">
                           <button class="btn btn-sm btn-edit" onclick="editTable(this)" title="Sửa bàn">
                               <i class="fas fa-edit"></i>
                           </button>
                           <button class="btn btn-sm btn-delete" onclick="deleteTable(this)" title="Xóa bàn">
                               <i class="fas fa-trash"></i>
                           </button>
                       </div>`;
                }
                
                return `
                    <tr data-id="${table.maban}" data-table-number="${table.soban || ''}">
                        <td>${table.soban || ''}</td>
                        <td>${table.succhua || 0} người</td>
                        <td><span class="badge bg-${badgeClass}">${statusText}</span></td>
                        <td>
                            <div id="qrcode-${table.maban}" class="d-inline-block"></div>
                            <button class="btn btn-sm btn-info ms-2" 
                                    data-table-id="${table.maban}" 
                                    data-table-number="${table.soban || ''}"
                                    data-qr="${qrUrl}" 
                                    onclick="downloadQR(this)">
                                Xem QR
                            </button>
                        </td>
                        <td class="text-end">
                            ${actionButtons}
                        </td>
                    </tr>`;
            }).join('');

            tables.forEach(table => {
                const qrContainer = document.getElementById(`qrcode-${table.maban}`);
                if (qrContainer) {
                    qrContainer.innerHTML = '';
                    new QRCode(qrContainer, {
                        text: `${QR_BASE_URL}?table=${encodeURIComponent(table.soban || '')}`,
                        width: 60,
                        height: 60
                    });
                }
            });
        }
    } catch (error) {
        console.error('Failed to load tables:', error);
        showToast(error.message || 'Không thể tải dữ liệu bàn', 'error');
    } finally {
        hideLoader();
    }
}

function editTable(button) {
    const row = button.closest('tr');
    const maban = row.dataset.id;
    const soban = row.cells[0].textContent;
    const succhua = parseInt(row.cells[1].textContent);
    const trangthai = row.cells[2].querySelector('.badge').textContent;

    // Kiểm tra trạng thái bàn
    if (trangthai === 'đang sử dụng') {
        showToast('Không thể chỉnh sửa bàn đang được sử dụng', 'error');
        return;
    }

    resetTableModal('edit');
    document.getElementById('tableEditRowIndex').value = maban;
    document.getElementById('tableNumber').value = `Bàn ${soban}`;
    document.getElementById('tableCapacity').value = succhua;
    document.getElementById('tableStatus').value = trangthai;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('tableModal')).show();
}

async function saveTableItem() {
    const maban = document.getElementById('tableEditRowIndex').value;
    const capacityValue = document.getElementById('tableCapacity').value;
    const succhua = parseInt(capacityValue, 10);
    const isEdit = Boolean(maban);

    if (isNaN(succhua) || succhua < 1) {
        showToast('Sức chứa phải là số lớn hơn 0', 'error');
        document.getElementById('tableCapacity').focus();
        return;
    }

    showLoader();
    const payload = {
        SUCCHUA: succhua
    };

    try {
        const response = isEdit
            ? await APIClient.put(TABLE_ENDPOINTS.UPDATE(parseInt(maban, 10)), payload)
            : await APIClient.post(TABLE_ENDPOINTS.CREATE, payload);

        const message = isEdit 
            ? 'Cập nhật sức chứa bàn thành công'
            : `Thêm bàn mới thành công! Số bàn: ${response.data?.soban || 'chưa xác định'}`;
        
        showToast(response.message || message, 'success');
        bootstrap.Modal.getInstance(document.getElementById('tableModal')).hide();
        resetTableModal('add');
        await loadTables();
    } catch (error) {
        console.error('Lỗi khi lưu bàn:', error);
        const errorMessage = isEdit 
            ? 'Có lỗi xảy ra khi cập nhật sức chứa bàn'
            : 'Có lỗi xảy ra khi thêm bàn mới';
        showToast(error.message || errorMessage, 'error');
    } finally {
        hideLoader();
    }
}

function deleteTable(button) {
    const row = button.closest('tr');
    const trangthai = row.cells[2].querySelector('.badge').textContent;
    
    // Kiểm tra trạng thái bàn
    if (trangthai === 'đang sử dụng') {
        showToast('Không thể xóa bàn đang được sử dụng', 'error');
        return;
    }
    
    deleteTargetButton = button;
    
    // Get table number for confirmation
    const tableNumber = row.cells[0].textContent;
    
    // Update confirmation modal content
    const modal = document.getElementById('deleteTableModal');
    const modalBody = modal?.querySelector('.modal-body p:first-child');
    if (modalBody) {
        modalBody.textContent = `Bạn có chắc chắn muốn xóa bàn số ${tableNumber}?`;
    }

    bootstrap.Modal.getOrCreateInstance(modal)?.show();
}

async function confirmDeleteTable() {
    if (!deleteTargetButton) {
        return;
    }

    const row = deleteTargetButton.closest('tr');
    const maban = row?.dataset?.id;
    if (!maban) {
        return;
    }

    showLoader();
    try {
        const response = await APIClient.delete(TABLE_ENDPOINTS.DELETE(maban));
        showToast(response.message || 'Xóa bàn thành công', 'success');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteTableModal'))?.hide();
        await loadTables();
    } catch (error) {
        console.error('Lỗi khi xóa bàn:', error);
        showToast(error.message || 'Lỗi khi xóa bàn', 'error');
    } finally {
        hideLoader();
        deleteTargetButton = null;
    }
}

function downloadQR(source) {
    const isElement = typeof source === 'object' && source !== null && source.dataset;
    const tableId = isElement ? source.dataset.tableId : String(source);
    const tableNum = isElement ? source.dataset.tableNumber : '';
    
    // Lấy số bàn thực tế từ bảng
    const tableRow = document.querySelector(`tr[data-id="${tableId}"]`);
    const tableNumber = tableRow ? tableRow.cells[0].textContent.trim() : (tableNum || tableId);
    
    const qrUrl = `${QR_BASE_URL}?table=${encodeURIComponent(tableNumber)}`;

    // Thông tin nhà hàng cố định
    const restaurantName = 'Hoa Thanh Quế';
    const address = 'Phan Tây Nhạc-Nam Từ Liêm-Hà Nội';
    const phone = '0393306437';
    const logoUrl = window.location.origin + '/Quanly/public/img/logo.jpg';

    // Cập nhật thông tin
    document.getElementById('qrRestaurantName')?.replaceChildren(restaurantName);
    document.getElementById('qrRestaurantAddress')?.replaceChildren(address);
    document.getElementById('qrRestaurantPhone')?.replaceChildren(phone ? `ĐT: ${phone}` : '');

    const logoEl = document.getElementById('qrRestaurantLogo');
    if (logoEl) {
        logoEl.src = logoUrl;
        logoEl.classList.remove('d-none');
        logoEl.onerror = () => {
            // Nếu không load được SVG, tạo logo bằng canvas
            console.log('Logo SVG không load được, tạo fallback');
            const logoCanvas = document.createElement('canvas');
            logoCanvas.width = 80;
            logoCanvas.height = 80;
            const logoCtx = logoCanvas.getContext('2d');
            
            logoCtx.fillStyle = '#ff6b35';
            logoCtx.beginPath();
            logoCtx.arc(40, 40, 35, 0, 2 * Math.PI);
            logoCtx.fill();
            
            logoCtx.fillStyle = '#ffffff';
            logoCtx.textAlign = 'center';
            logoCtx.font = 'bold 14px Arial';
            logoCtx.fillText('HOA', 40, 30);
            logoCtx.font = 'bold 12px Arial';
            logoCtx.fillText('THANH', 40, 44);
            logoCtx.fillText('QUÉ', 40, 56);
            
            logoEl.src = logoCanvas.toDataURL();
        };
    }

    // Tạo QR code với kích thước tương ứng tỉ lệ file tải xuống
    document.getElementById('qrPreview').innerHTML = '';
    new QRCode(document.getElementById('qrPreview'), {
        text: qrUrl,
        width: 180,
        height: 180
    });

    // Hiển thị số bàn trong modal (sử dụng tableNumber đã lấy ở trên)
    document.getElementById('qrTableName').textContent = `Bàn ${tableNumber}`;

    bootstrap.Modal.getOrCreateInstance(document.getElementById('qrPreviewModal')).show();

    // Tải xuống
    const downloadBtn = document.getElementById('downloadQRBtn');
    if (!downloadBtn) return;

    downloadBtn.onclick = () => {
                const qrCanvas = document.getElementById('qrPreview').querySelector('canvas');
                const canvas = document.createElement('canvas');
                canvas.width = 600;
                canvas.height = 800;
                const ctx = canvas.getContext('2d');

                // Background trắng với viền
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.strokeStyle = '#dddddd';
                ctx.lineWidth = 2;
                ctx.strokeRect(10, 10, canvas.width - 20, canvas.height - 20);

                ctx.textAlign = 'center';
                ctx.fillStyle = '#000000';

                // Logo ở trên cùng - tăng kích thước cho canvas lớn hơn
                const logoSize = 150;
                const logoY = 40;
                
                // Vẽ logo trực tiếp
                const logoX = (canvas.width - logoSize) / 2;
                
                // Thử load logo từ file trước
                const logoImg = new Image();
                logoImg.crossOrigin = 'anonymous';
                logoImg.onload = () => {
                    // Vẽ logo tròn từ file
                    ctx.save();
                    ctx.beginPath();
                    ctx.arc(logoX + logoSize/2, logoY + logoSize/2, logoSize/2, 0, 2 * Math.PI);
                    ctx.clip();
                    ctx.drawImage(logoImg, logoX, logoY, logoSize, logoSize);
                    ctx.restore();
                    drawContent();
                };
                logoImg.onerror = () => {
                    // Nếu không load được, vẽ logo bằng canvas
                    console.log('Không load được logo file, vẽ fallback');
                    ctx.fillStyle = '#ff6b35';
                    ctx.beginPath();
                    ctx.arc(logoX + logoSize/2, logoY + logoSize/2, logoSize/2, 0, 2 * Math.PI);
                    ctx.fill();
                    
                    ctx.fillStyle = '#ffffff';
                    ctx.font = 'bold 24px Arial';
                    ctx.fillText('HOA', logoX + logoSize/2, logoY + logoSize/2 - 20);
                    ctx.font = 'bold 20px Arial';
                    ctx.fillText('THANH', logoX + logoSize/2, logoY + logoSize/2);
                    ctx.fillText('QUÉ', logoX + logoSize/2, logoY + logoSize/2 + 20);
                    
                    drawContent();
                };
                logoImg.src = logoUrl;

                function drawContent() {
                    // Tên nhà hàng (chữ to, đậm, màu xanh dương)
                    ctx.font = 'bold 40px Arial';
                    ctx.fillStyle = '#007bff';  // Màu xanh dương
                    ctx.fillText(restaurantName || 'Hoa Thanh Quế', canvas.width / 2, logoY + logoSize + 50);

                    // Địa chỉ (chữ xám, cỡ vừa)
                    if (address) {
                        ctx.font = '22px Arial';
                        ctx.fillStyle = '#666666';
                        ctx.fillText(address, canvas.width / 2, logoY + logoSize + 90);
                    }

                    // Số điện thoại (chữ xám, cỡ vừa)
                    if (phone) {
                        ctx.font = '22px Arial';
                        ctx.fillStyle = '#666666';
                        ctx.fillText(`ĐT: ${phone}`, canvas.width / 2, logoY + logoSize + 120);
                    }

                    // QR Code (to hơn, ở giữa)
                    const qrSize = 350;
                    const qrX = (canvas.width - qrSize) / 2;
                    const qrY = logoY + logoSize + 160;
                    ctx.drawImage(qrCanvas, qrX, qrY, qrSize, qrSize);

                    // Số bàn (chữ lớn, đậm, màu đen ở dưới QR)
                    ctx.font = 'bold 35px Arial';
                    ctx.fillStyle = '#000000';
                    ctx.fillText(`Bàn ${tableNumber}`, canvas.width / 2, qrY + qrSize + 55);

                    // Tải xuống
                    downloadCanvas(canvas, `QR_Ban_${tableNumber}_HoaThanhQue.png`);
                }
            };

        function downloadCanvas(canvas, filename) {
            canvas.toBlob(blob => {
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = filename;
                a.click();
                URL.revokeObjectURL(url);
            }, 'image/png');
        }
    };


function searchTable() {
    const searchInput = document.getElementById('searchTable');
    if (!searchInput) return;
    const search = searchInput.value.toLowerCase();
    const rows = document.getElementById('tableTableBody')?.getElementsByTagName('tr') || [];
    for (let row of rows) {
        if (!row.cells || row.cells.length === 0) continue;
        const tableNumber = row.cells[0].textContent.toLowerCase();
        row.style.display = tableNumber.includes(search) ? '' : 'none';
    }
}

function resetTableFilters() {
    const searchInput = document.getElementById('searchTable');
    const statusSelect = document.getElementById('statusFilter');
    if (searchInput) {
        searchInput.value = '';
    }
    if (statusSelect) {
        statusSelect.value = '';
    }
    loadTables();
}