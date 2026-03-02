<?php
/**
 * Dashboard View
 */
$title = 'Dashboard - QR Ordering System';
$currentPage = 'dashboard';
$additionalCSS = [];
$additionalJS = [];

ob_start();
?>

<!-- Dashboard Content -->
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
        <p class="text-muted">Tổng quan hệ thống</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
        <div class="card text-white bg-primary h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="card-title text-uppercase mb-0 small">Doanh thu hôm nay</h6>
                        <h4 class="mt-2 mb-0" id="todayRevenue">0 ₫</h4>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-dollar-sign fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
        <div class="card text-white bg-success h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="card-title text-uppercase mb-0 small">Đơn hàng hôm nay</h6>
                        <h4 class="mt-2 mb-0" id="todayOrders">0</h4>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-shopping-cart fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
        <div class="card text-white bg-info h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="card-title text-uppercase mb-0 small">Món ăn</h6>
                        <h4 class="mt-2 mb-0" id="totalMenuItems">0</h4>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-utensils fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
        <div class="card text-white bg-warning h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="card-title text-uppercase mb-0 small">Bàn</h6>
                        <h4 class="mt-2 mb-0" id="totalTables">0</h4>
                    </div>
                    <div class="flex-shrink-0">
                        <i class="fas fa-table fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row mb-4">
    <div class="col-lg-8 col-md-12 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-line"></i> Doanh thu 7 ngày qua</h5>
            </div>
            <div class="card-body">
                <div class="chart-container" style="position: relative; height: 300px;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 col-md-12 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-chart-pie"></i> Trạng thái đơn hàng</h5>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div class="chart-container" style="position: relative; height: 250px; width: 100%;">
                    <canvas id="orderStatusChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders -->
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-clock"></i> Đơn hàng gần đây</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Mã đơn</th>
                                <th>Bàn</th>
                                <th>Thời gian</th>
                                <th>Tổng tiền</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody id="recentOrdersTable">
                            <tr>
                                <td colspan="5" class="text-center">Đang tải...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

<script>
// Dashboard data
let revenueChart, orderStatusChart;

// Load dashboard data
async function loadDashboardData() {
    try {
        showLoader();
        
        // Load statistics
        await Promise.all([
            loadStatistics(),
            loadRevenueChart(),
            loadOrderStatusChart(),
            loadRecentOrders()
        ]);
        
    } catch (error) {
        console.error('Error loading dashboard:', error);
        showToast('Lỗi tải dữ liệu dashboard', 'error');
    } finally {
        hideLoader();
    }
}

// Load statistics
async function loadStatistics() {
    try {
        const today = new Date().toISOString().split('T')[0];
        
        // Today's orders
        const ordersResponse = await APIClient.get(`${API.ORDERS.LIST}?start_date=${today}&end_date=${today}`);
        const orders = ordersResponse.data || [];
        
        document.getElementById('todayOrders').textContent = orders.length;
        
        // Today's revenue
        const revenue = orders.reduce((sum, order) => sum + parseFloat(order.total_amount || 0), 0);
        document.getElementById('todayRevenue').textContent = formatCurrency(revenue);
        
        // Total menu items
        const menuResponse = await APIClient.get(API.MENU.LIST);
        document.getElementById('totalMenuItems').textContent = (menuResponse.data || []).length;
        
        // Total tables
        const tablesResponse = await APIClient.get(API.TABLES.LIST);
        document.getElementById('totalTables').textContent = (tablesResponse.data || []).length;
        
    } catch (error) {
        console.error('Error loading statistics:', error);
    }
}

// Load revenue chart (last 7 days)
async function loadRevenueChart() {
    try {
        const endDate = new Date();
        const startDate = new Date();
        startDate.setDate(startDate.getDate() - 6);
        
        const start = startDate.toISOString().split('T')[0];
        const end = endDate.toISOString().split('T')[0];
        
        const response = await APIClient.get(`${API.ORDERS.REPORT}?start_date=${start}&end_date=${end}`);
        const data = response.data || [];
        
        const labels = [];
        const revenues = [];
        
        for (let i = 6; i >= 0; i--) {
            const date = new Date();
            date.setDate(date.getDate() - i);
            const dateStr = date.toISOString().split('T')[0];
            labels.push(date.toLocaleDateString('vi-VN', { day: '2-digit', month: '2-digit' }));
            
            const dayData = data.find(d => d.order_date === dateStr);
            revenues.push(dayData ? parseFloat(dayData.total_revenue) : 0);
        }
        
        const ctx = document.getElementById('revenueChart').getContext('2d');
        
        if (revenueChart) {
            revenueChart.destroy();
        }
        
        revenueChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Doanh thu (₫)',
                    data: revenues,
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return formatCurrency(value);
                            }
                        }
                    }
                }
            }
        });
        
    } catch (error) {
        console.error('Error loading revenue chart:', error);
    }
}

// Load order status chart
async function loadOrderStatusChart() {
    try {
        const response = await APIClient.get(API.ORDERS.LIST);
        const orders = response.data || [];
        
        const statusCount = {
            'pending': 0,
            'processing': 0,
            'completed': 0
        };
        
        orders.forEach(order => {
            if (statusCount.hasOwnProperty(order.order_status)) {
                statusCount[order.order_status]++;
            }
        });
        
        const ctx = document.getElementById('orderStatusChart').getContext('2d');
        
        if (orderStatusChart) {
            orderStatusChart.destroy();
        }
        
        orderStatusChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Chờ xử lý', 'Đang xử lý', 'Hoàn thành'],
                datasets: [{
                    data: [
                        statusCount.pending,
                        statusCount.processing,
                        statusCount.completed
                    ],
                    backgroundColor: [
                        'rgba(255, 206, 86, 0.8)',
                        'rgba(54, 162, 235, 0.8)',
                        'rgba(75, 192, 192, 0.8)'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
    } catch (error) {
        console.error('Error loading order status chart:', error);
    }
}

// Load recent orders
async function loadRecentOrders() {
    try {
        const response = await APIClient.get(`${API.ORDERS.LIST}?limit=10`);
        const orders = (response.data || []).slice(0, 10);
        
        const tbody = document.getElementById('recentOrdersTable');
        
        if (orders.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center">Chưa có đơn hàng nào</td></tr>';
            return;
        }
        
        tbody.innerHTML = orders.map(order => `
            <tr>
                <td>#${order.order_id}</td>
                <td>Bàn ${order.table_number || order.table_id}</td>
                <td>${new Date(order.order_time).toLocaleString('vi-VN')}</td>
                <td>${formatCurrency(order.total_amount)}</td>
                <td>${getStatusBadge(order.order_status)}</td>
            </tr>
        `).join('');
        
    } catch (error) {
        console.error('Error loading recent orders:', error);
        document.getElementById('recentOrdersTable').innerHTML = 
            '<tr><td colspan="5" class="text-center text-danger">Lỗi tải dữ liệu</td></tr>';
    }
}

// Get status badge
function getStatusBadge(status) {
    const badges = {
        'pending': '<span class="badge bg-warning">Chờ xử lý</span>',
        'processing': '<span class="badge bg-info">Đang xử lý</span>',
        'completed': '<span class="badge bg-success">Hoàn thành</span>'
    };
    return badges[status] || status;
}

// Format currency
function formatCurrency(amount) {
    return Number(amount || 0).toLocaleString('vi-VN') + ' ₫';
}

// Helper functions
function showLoader() {
    document.getElementById('loader').style.display = 'flex';
}

function hideLoader() {
    document.getElementById('loader').style.display = 'none';
}

function showToast(message, type = 'success') {
    const toast = document.getElementById('successToast');
    const toastBody = toast.querySelector('.toast-body');
    toastBody.textContent = message;
    
    if (type === 'error') {
        toast.classList.remove('bg-success');
        toast.classList.add('bg-danger');
    } else {
        toast.classList.remove('bg-danger');
        toast.classList.add('bg-success');
    }
    
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    loadDashboardData();
    
    // Refresh every 5 minutes
    setInterval(loadDashboardData, 5 * 60 * 1000);
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin.php';
?>
