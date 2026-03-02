// order_form.js
// Functions to submit a cart as an order_form and display confirmation

async function submitOrderForm(tableId) {
    if (!tableId) {
        alert('Không xác định bàn');
        return;
    }

    const submitBtn = document.getElementById('submitOrderBtn');
    if (submitBtn) submitBtn.disabled = true;

    const notes = document.getElementById('cartNotes')?.value || '';
    const formData = new FormData();
    formData.append('table_id', tableId);
    if (notes) formData.append('notes', notes);

    try {
        const resp = await fetch('/Quanly/public/api/customer/order-form/submit', { method: 'POST', body: formData });
        const payload = await resp.json();
        if (payload.status === 'success') {
            const id = payload.phieu_dat_hang_id || payload.order_form_id;
            // show modal if present
            const msgEl = document.getElementById('orderModalMessage');
            const viewBtn = document.getElementById('orderModalViewBtn');
            if (msgEl) msgEl.textContent = 'Đặt món thành công. Mã phiếu: #' + id;
            if (viewBtn) viewBtn.href = '/Quanly/public/customer/customerorderform?id=' + encodeURIComponent(id);
            const modalEl = document.getElementById('orderFormModal');
            if (modalEl) {
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
            } else {
                alert('Đặt món thành công. Mã phiếu: #' + id);
                window.location.href = '/Quanly/public/customer/customerorderform?id=' + encodeURIComponent(id);
            }
        } else {
            alert(payload.message || 'Không thể tạo phiếu đặt');
        }
    } catch (err) {
        console.error(err);
        alert('Lỗi khi gửi yêu cầu: ' + err.message);
    } finally {
        if (submitBtn) submitBtn.disabled = false;
    }
}

// Hook submit button if present
document.addEventListener('DOMContentLoaded', function () {
    const submitBtn = document.getElementById('submitOrderBtn');
    if (submitBtn) {
        submitBtn.addEventListener('click', function () {
            const tableId = window.CUSTOMER_CONTEXT?.tableId || 0;
            submitOrderForm(tableId);
        });
    }
});
