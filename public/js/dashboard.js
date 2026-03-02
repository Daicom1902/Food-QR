const API_URL = window.API_BASE_URL || '/Quanly/public/api/';

function showLoader() {
    const loader = document.getElementById('loader');
    if (loader) loader.style.display = 'block';
}

function hideLoader() {
    const loader = document.getElementById('loader');
    if (loader) loader.style.display = 'none';
}

function showToast(message, type = 'success') {
    const toast = document.getElementById('successToast');
    if (!toast) {
        console.log(type.toUpperCase() + ': ' + message);
        return;
    }
    const body = toast.querySelector('.toast-body');
    if (body) body.textContent = message;
    toast.classList.remove('bg-success', 'bg-danger');
    toast.classList.add(type === 'success' ? 'bg-success' : 'bg-danger');
    try {
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();
    } catch (e) {
        console.log('Toast show error', e);
    }
}

function showSection(sectionId) {
    // Be defensive: the app uses multi-page PHP files. If there are no in-page
    // sections, navigate to the corresponding page. Otherwise show/hide
    // sections safely (guarding nulls).
    const sections = document.querySelectorAll('.section');
    if (!sections || sections.length === 0) {
        // Try to navigate to a page named like `${sectionId}.php` under pages/
        try {
            window.location.href = `/Quanly/Qly/pages/${sectionId}.php`;
        } catch (e) {
            console.error('Cannot navigate to section/page', e);
        }
        return;
    }

    sections.forEach(section => {
        if (section && section.classList) section.classList.add('d-none');
    });

    const target = document.getElementById(sectionId);
    if (target && target.classList) {
        target.classList.remove('d-none');
    } else {
        console.warn(`Section with id "${sectionId}" not found in DOM`);
    }

    const sectionLink = document.querySelector(`a[href="#${sectionId}"]`);
    const titleEl = document.getElementById('section-title');
    if (sectionLink && titleEl) titleEl.textContent = sectionLink.textContent;

    document.querySelectorAll('.nav-link').forEach(link => {
        if (link && link.classList) link.classList.remove('active');
        if (link && (link.getAttribute('href') === `#${sectionId}` || link.getAttribute('href') === `${sectionId}.php`)) {
            if (link.classList) link.classList.add('active');
        }
    });

    // Load data for the section (call only if functions exist)
    if (sectionId === 'dashboard' && typeof loadDashboard === 'function') loadDashboard();
    if (sectionId === 'menu' && typeof loadMenuItems === 'function') loadMenuItems();
    if (sectionId === 'tables' && typeof loadTables === 'function') loadTables();
    if (sectionId === 'orders' && typeof loadOrders === 'function') loadOrders();
    if (sectionId === 'users' && typeof loadUsers === 'function') loadUsers();
    if (sectionId === 'reports' && typeof loadReports === 'function') loadReports();
    if (sectionId === 'settings' && typeof loadSettings === 'function') loadSettings();
}

function toggleSidebar() {
    document.querySelector('.sidebar').classList.toggle('active');
    document.querySelector('.content').classList.toggle('active');
}

// Dashboard
function loadDashboard() {
    if (!document.getElementById('totalOrders')) return; // not on dashboard page
    showLoader();
    fetch(API_URL + 'orders.php')
        .then(response => response.json())
        .then(data => {
            hideLoader();
            if (data.status === 'success') {
                const orders = data.data;
                const totalOrders = orders.length;
                const revenueToday = orders
                    .filter(o => new Date(o.created_at).toDateString() === new Date().toDateString())
                    .reduce((sum, o) => sum + parseFloat(o.final_amount), 0);
                const tablesEndpoint = window.API?.TABLES?.LIST || (API_URL + 'tables');
                fetch(tablesEndpoint)
                    .then(response => response.json())
                    .then(tableData => {
                        const tablesInUse = orders.filter(o => o.status === 'Đang xử lý').length;
                        const totalTables = tableData.data.length;

                        document.getElementById('totalOrders').textContent = totalOrders;
                        document.getElementById('revenueToday').textContent = revenueToday.toLocaleString('vi-VN') + ' VNĐ';
                        document.getElementById('tablesInUse').textContent = `${tablesInUse}/${totalTables}`;
                        document.getElementById('dashboardDate').textContent = new Date().toLocaleDateString('vi-VN');

                        // Chart - destroy existing chart if present
                        const chartCanvas = document.getElementById('overviewChart');
                        if (chartCanvas) {
                            const existing = Chart.getChart(chartCanvas);
                            if (existing) existing.destroy();
                            const ctx = chartCanvas.getContext('2d');
                            new Chart(ctx, {
                                type: 'line',
                                data: {
                                    labels: ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'],
                                    datasets: [{
                                        label: 'Doanh Thu',
                                        data: orders
                                            .filter(o => new Date(o.created_at) >= new Date(new Date().setDate(new Date().getDate() - 7)))
                                            .reduce((acc, o) => {
                                                const day = new Date(o.created_at).getDay();
                                                acc[day === 0 ? 6 : day - 1] += parseFloat(o.final_amount);
                                                return acc;
                                            }, [0, 0, 0, 0, 0, 0, 0]),
                                        borderColor: '#007bff',
                                        fill: false
                                    }]
                                },
                                options: { responsive: true }
                            });
                        }
                    })
                    .catch(err => {
                        console.error('Failed to load tables:', err);
                        showToast('Không thể tải dữ liệu bàn', 'error');
                    });
            }
        })
        .catch(err => {
            hideLoader();
            console.error('Failed to load orders:', err);
            showToast('Không thể tải dữ liệu đơn hàng', 'error');
        });
}
