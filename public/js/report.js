/**
 * Report.js - Báo cáo doanh thu và thống kê món ăn bán chạy
 * Layout: 2 cột song song (doanh thu + món bán chạy)
 */

// Global variables
let revenueData = [];
let bestsellerData = [];

// ============================================================================
// INITIALIZATION
// ============================================================================

document.addEventListener('DOMContentLoaded', function() {
    initDateFilters();
    initYearSelects();
    
    // Set default dates (last 30 days)
    const today = new Date();
    const last30Days = new Date(today);
    last30Days.setDate(today.getDate() - 30);
    
    document.getElementById('reportEndDate').value = formatDate(today);
    document.getElementById('reportStartDate').value = formatDate(last30Days);
    
    // Set current month
    const currentMonth = today.getMonth() + 1;
    document.getElementById('reportMonth').value = currentMonth;
    
    // Tự động tải báo cáo khi vào trang
    generateReport();
});

function initDateFilters() {
    changeReportType();
}

function initYearSelects() {
    const currentYear = new Date().getFullYear();
    const yearSelects = ['reportMonthYear', 'reportYear'];
    
    yearSelects.forEach(selectId => {
        const select = document.getElementById(selectId);
        if (select) {
            select.innerHTML = '';
            for (let year = currentYear; year >= currentYear - 5; year--) {
                const option = document.createElement('option');
                option.value = year;
                option.textContent = year;
                select.appendChild(option);
            }
        }
    });
}

function formatDate(date) {
    return date.toISOString().split('T')[0];
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND'
    }).format(amount);
}

function formatNumber(num) {
    return new Intl.NumberFormat('vi-VN').format(num);
}

// ============================================================================
// FILTER TYPE CHANGES
// ============================================================================

function changeReportType() {
    const type = document.getElementById('reportType').value;
    
    // Hide all filters
    document.querySelectorAll('.filter-day, .filter-month, .filter-year').forEach(el => {
        el.style.display = 'none';
    });
    
    // Show relevant filters
    if (type === 'day') {
        document.querySelectorAll('.filter-day').forEach(el => el.style.display = 'block');
    } else if (type === 'month') {
        document.querySelectorAll('.filter-month').forEach(el => el.style.display = 'block');
    } else if (type === 'year') {
        document.querySelectorAll('.filter-year').forEach(el => el.style.display = 'block');
    }
}

// ============================================================================
// MAIN REPORT FUNCTION - Gọi cả 2 báo cáo cùng lúc
// ============================================================================

async function generateReport() {
    const type = document.getElementById('reportType').value;
    let startDate, endDate;
    
    // Get date range based on type
    if (type === 'day') {
        startDate = document.getElementById('reportStartDate').value;
        endDate = document.getElementById('reportEndDate').value;
        
        if (!startDate || !endDate) {
            showToast('Vui lòng chọn ngày bắt đầu và kết thúc', 'error');
            return;
        }
    } else if (type === 'month') {
        const month = document.getElementById('reportMonth').value;
        const year = document.getElementById('reportMonthYear').value;
        startDate = `${year}-${month.toString().padStart(2, '0')}-01`;
        const lastDay = new Date(year, month, 0).getDate();
        endDate = `${year}-${month.toString().padStart(2, '0')}-${lastDay}`;
    } else if (type === 'year') {
        const year = document.getElementById('reportYear').value;
        startDate = `${year}-01-01`;
        endDate = `${year}-12-31`;
    }
    
    const limit = document.getElementById('topLimit').value;
    
    showLoader();
    
    try {
        // Gọi cả 2 API song song
        const [revenueResponse, bestsellerResponse] = await Promise.all([
            fetch(`${API_BASE_URL}payments/report?start_date=${startDate}&end_date=${endDate}&type=${type}`),
            fetch(`${API_BASE_URL}payments/bestsellers?limit=${limit}&start_date=${startDate}&end_date=${endDate}`)
        ]);
        
        const revenueResult = await revenueResponse.json();
        const bestsellerResult = await bestsellerResponse.json();
        
        hideLoader();
        
        // Xử lý báo cáo doanh thu
        if (revenueResult.status === 'success') {
            revenueData = revenueResult.data || [];
            const summary = revenueResult.summary || {};
            
            // Update summary cards
            document.getElementById('totalRevenue').textContent = formatCurrency(summary.total_revenue || 0);
            document.getElementById('totalOrders').textContent = formatNumber(summary.total_orders || 0);
            document.getElementById('avgOrderValue').textContent = formatCurrency(summary.avg_order_value || 0);
            document.getElementById('totalItemsSold').textContent = formatNumber(summary.total_items || 0);
            
            // Update table
            updateRevenueTable(revenueData, summary.total_revenue || 0, summary.total_orders || 0);
        }
        
        // Xử lý báo cáo món bán chạy
        if (bestsellerResult.status === 'success') {
            bestsellerData = bestsellerResult.data || [];
            const summary = bestsellerResult.summary || {};
            
            // Update top selling badge
            if (summary.top_by_quantity) {
                document.getElementById('topSellingItem').textContent = summary.top_by_quantity.name;
                document.getElementById('topSellingBadge').style.display = 'inline-block';
            } else {
                document.getElementById('topSellingItem').textContent = '-';
                document.getElementById('topSellingBadge').style.display = 'none';
            }
            
            // Update table
            updateBestsellerTable(bestsellerData);
        }
        
        if (revenueData.length === 0 && bestsellerData.length === 0) {
            showToast('Không có dữ liệu trong khoảng thời gian này', 'warning');
        }
        
    } catch (error) {
        hideLoader();
        console.error('Error generating report:', error);
        showToast('Lỗi kết nối server', 'error');
    }
}

// ============================================================================
// UPDATE TABLES
// ============================================================================

function updateRevenueTable(data, totalRevenue, totalOrders) {
    const tbody = document.getElementById('revenueTableBody');
    const tfoot = document.getElementById('revenueTableFoot');
    
    if (data.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="3" class="text-center text-muted py-4">
                    <i class="fas fa-inbox"></i> Không có dữ liệu
                </td>
            </tr>
        `;
        tfoot.style.display = 'none';
        return;
    }
    
    tbody.innerHTML = data.map(row => `
        <tr>
            <td>${row.label}</td>
            <td class="text-center">${formatNumber(row.orders)}</td>
            <td class="text-end">${formatCurrency(row.revenue)}</td>
        </tr>
    `).join('');
    
    // Update footer
    tfoot.style.display = 'table-footer-group';
    document.getElementById('footTotalOrders').textContent = formatNumber(totalOrders);
    document.getElementById('footTotalRevenue').textContent = formatCurrency(totalRevenue);
}

function updateBestsellerTable(data) {
    const tbody = document.getElementById('bestsellerTableBody');
    
    if (data.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="4" class="text-center text-muted py-4">
                    <i class="fas fa-inbox"></i> Không có dữ liệu
                </td>
            </tr>
        `;
        return;
    }
    
    tbody.innerHTML = data.map((item, index) => {
        let rankBadge = '';
        if (index === 0) rankBadge = '<span class="badge bg-warning text-dark"><i class="fas fa-trophy"></i> 1</span>';
        else if (index === 1) rankBadge = '<span class="badge bg-secondary">2</span>';
        else if (index === 2) rankBadge = '<span class="badge bg-danger">3</span>';
        else rankBadge = `<span class="badge bg-light text-dark">${index + 1}</span>`;
        
        return `
            <tr>
                <td class="text-center">${rankBadge}</td>
                <td><strong>${item.name}</strong></td>
                <td class="text-center"><span class="badge bg-primary">${formatNumber(item.quantity)}</span></td>
                <td class="text-end"><strong>${formatCurrency(item.revenue)}</strong></td>
            </tr>
        `;
    }).join('');
}

// ============================================================================
// EXPORT FUNCTIONS
// ============================================================================

function exportAllReport() {
    if (revenueData.length === 0 && bestsellerData.length === 0) {
        showToast('Không có dữ liệu để xuất', 'warning');
        return;
    }
    
    const wb = XLSX.utils.book_new();
    
    // Lấy thông tin filter hiện tại
    const reportType = document.getElementById('reportType').value;
    let dateRange = '';
    if (reportType === 'day') {
        const start = document.getElementById('reportStartDate').value;
        const end = document.getElementById('reportEndDate').value;
        dateRange = `Từ ${formatDateVN(start)} đến ${formatDateVN(end)}`;
    } else if (reportType === 'month') {
        const month = document.getElementById('reportMonth').value;
        const year = document.getElementById('reportMonthYear').value;
        dateRange = `Tháng ${month}/${year}`;
    } else if (reportType === 'year') {
        const year = document.getElementById('reportYear').value;
        dateRange = `Năm ${year}`;
    }
    
    // Sheet 1: Doanh thu
    if (revenueData.length > 0) {
        // Tạo dữ liệu với header và thông tin
        const wsData = [
            ['BÁO CÁO DOANH THU'],
            [dateRange],
            [''],
            ['Thời gian', 'Số đơn hàng', 'Doanh thu (VNĐ)']
        ];
        
        // Thêm dữ liệu
        revenueData.forEach(row => {
            wsData.push([row.label, row.orders, row.revenue]);
        });
        
        // Thêm dòng tổng
        const totalRevenue = revenueData.reduce((sum, r) => sum + r.revenue, 0);
        const totalOrders = revenueData.reduce((sum, r) => sum + r.orders, 0);
        wsData.push(['']);
        wsData.push(['TỔNG CỘNG', totalOrders, totalRevenue]);
        
        const wsRevenue = XLSX.utils.aoa_to_sheet(wsData);
        
        // Định dạng độ rộng cột
        wsRevenue['!cols'] = [
            { wch: 20 },  // Thời gian
            { wch: 15 },  // Số đơn hàng
            { wch: 20 }   // Doanh thu
        ];
        
        // Merge cells cho tiêu đề
        wsRevenue['!merges'] = [
            { s: { r: 0, c: 0 }, e: { r: 0, c: 2 } },  // Tiêu đề
            { s: { r: 1, c: 0 }, e: { r: 1, c: 2 } }   // Ngày tháng
        ];
        
        XLSX.utils.book_append_sheet(wb, wsRevenue, 'Doanh thu');
    }
    
    // Sheet 2: Món bán chạy
    if (bestsellerData.length > 0) {
        const wsData = [
            ['THỐNG KÊ MÓN ĂN BÁN CHẠY'],
            [dateRange],
            [''],
            ['Hạng', 'Tên món', 'Số lượng bán', 'Đơn giá (VNĐ)', 'Doanh thu (VNĐ)']
        ];
        
        // Thêm dữ liệu
        bestsellerData.forEach((item, index) => {
            wsData.push([index + 1, item.name, item.quantity, item.price, item.revenue]);
        });
        
        // Thêm dòng tổng
        const totalQty = bestsellerData.reduce((sum, r) => sum + r.quantity, 0);
        const totalRevenue = bestsellerData.reduce((sum, r) => sum + r.revenue, 0);
        wsData.push(['']);
        wsData.push(['', 'TỔNG CỘNG', totalQty, '', totalRevenue]);
        
        const wsBestseller = XLSX.utils.aoa_to_sheet(wsData);
        
        // Định dạng độ rộng cột
        wsBestseller['!cols'] = [
            { wch: 8 },   // Hạng
            { wch: 25 },  // Tên món
            { wch: 15 },  // Số lượng bán
            { wch: 18 },  // Đơn giá
            { wch: 20 }   // Doanh thu
        ];
        
        // Merge cells cho tiêu đề
        wsBestseller['!merges'] = [
            { s: { r: 0, c: 0 }, e: { r: 0, c: 4 } },  // Tiêu đề
            { s: { r: 1, c: 0 }, e: { r: 1, c: 4 } }   // Ngày tháng
        ];
        
        XLSX.utils.book_append_sheet(wb, wsBestseller, 'Món bán chạy');
    }
    
    const fileName = `Bao_cao_${new Date().toISOString().split('T')[0]}.xlsx`;
    XLSX.writeFile(wb, fileName);
    
    showToast('Xuất báo cáo thành công!', 'success');
}

// Helper function để format ngày tiếng Việt
function formatDateVN(dateStr) {
    if (!dateStr) return '';
    const parts = dateStr.split('-');
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

// Legacy functions for backward compatibility
function generateRevenueReport() {
    generateReport();
}

function generateBestsellerReport() {
    generateReport();
}

function exportRevenueReport() {
    exportAllReport();
}

function exportBestsellerReport() {
    exportAllReport();
}

function loadReports() {
    generateReport();
}

function exportReport() {
    exportAllReport();
}

function exportReportToExcel() {
    exportAllReport();
}