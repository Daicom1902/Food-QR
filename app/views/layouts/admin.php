<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'QR Ordering System' ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/Quanly/public/css/css/style.css">
    <link rel="stylesheet" href="/Quanly/public/css/css/admin-common.css">
    <?php if (isset($additionalCSS)): ?>
        <?php foreach ($additionalCSS as $css): ?>
            <link rel="stylesheet" href="<?= $css ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function normalize_permission_slug($value) {
    $value = trim(mb_strtolower((string)$value));
    
    // Vietnamese character mapping
    $vietnamese = [
        'à','á','ạ','ả','ã','â','ầ','ấ','ậ','ẩ','ẫ','ă','ằ','ắ','ặ','ẳ','ẵ',
        'è','é','ẹ','ẻ','ẽ','ê','ề','ế','ệ','ể','ễ',
        'ì','í','ị','ỉ','ĩ',
        'ò','ó','ọ','ỏ','õ','ô','ồ','ố','ộ','ổ','ỗ','ơ','ờ','ớ','ợ','ở','ỡ',
        'ù','ú','ụ','ủ','ũ','ư','ừ','ứ','ự','ử','ữ',
        'ỳ','ý','ỵ','ỷ','ỹ',
        'đ'
    ];
    $ascii = [
        'a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a',
        'e','e','e','e','e','e','e','e','e','e','e',
        'i','i','i','i','i',
        'o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o',
        'u','u','u','u','u','u','u','u','u','u','u',
        'y','y','y','y','y',
        'd'
    ];
    
    $value = str_replace($vietnamese, $ascii, $value);
    return preg_replace('/[^a-z0-9]/', '', $value);
}

$permissionSlugs = $_SESSION['permission_slugs'] ?? [];
if (!is_array($permissionSlugs)) {
    $permissionSlugs = [];
}

if (empty($permissionSlugs) && !empty($_SESSION['role'])) {
    $permissionSlugs[] = normalize_permission_slug($_SESSION['role']);
}

$permissionSlugs = array_values(array_unique(array_filter(array_map('normalize_permission_slug', $permissionSlugs))));
$isAdminRole = !empty(array_intersect($permissionSlugs, ['quanly', 'admin', 'superadmin']));
?>
    <!-- Header -->
    <?php if (!isset($hideHeader) || !$hideHeader): ?>
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
            <div class="container-fluid">
                <!-- Mobile sidebar toggle -->
                <button class="btn btn-outline-light d-lg-none me-2" type="button" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                
                <a class="navbar-brand d-flex align-items-center" href="/Quanly/public/admin/orders">
                    <img src="/Quanly/public/img/logo.jpg" alt="Logo" class="navbar-logo d-inline-block align-top me-2">
                </a>
                
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle"></i> 
                                <?= $_SESSION['username'] ?? 'User' ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="/Quanly/public/admin/profile"><i class="fas fa-user"></i> Hồ sơ</a></li>
                                <li><a class="dropdown-item" href="/Quanly/public/admin/settings"><i class="fas fa-cog"></i> Cài đặt</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="#" onclick="logout()"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    <?php endif; ?>

    <!-- Sidebar & Content -->
    <div class="container-fluid">
        <div class="row">
            <!-- Desktop Sidebar -->
            <?php if (!isset($hideSidebar) || !$hideSidebar): ?>
                <nav class="col-lg-2 d-lg-block sidebar collapse" id="sidebarMenu">
                    <div class="position-sticky pt-3">
                        <ul class="nav flex-column">
                            <!-- Dashboard ẩn tạm thời
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'dashboard' ? 'active' : '' ?>" href="/Quanly/public/admin/dashboard">
                                    <i class="fas fa-tachometer-alt"></i> 
                                    <span class="ms-2">Dashboard</span>
                                </a>
                            </li>
                            -->
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'menu' ? 'active' : '' ?>" href="/Quanly/public/admin/menu">
                                    <i class="fas fa-utensils"></i> 
                                    <span class="ms-2">Quản lý Món ăn</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'categories' ? 'active' : '' ?>" href="/Quanly/public/admin/categories">
                                    <i class="fas fa-list"></i> 
                                    <span class="ms-2">Quản lý Danh mục</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'tables' ? 'active' : '' ?>" href="/Quanly/public/admin/tables">
                                    <i class="fas fa-table"></i> 
                                    <span class="ms-2">Quản lý Bàn</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'orders' ? 'active' : '' ?>" href="/Quanly/public/admin/orders">
                                    <i class="fas fa-shopping-cart"></i> 
                                    <span class="ms-2">Quản lý Đơn hàng</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'users' ? 'active' : '' ?>" href="/Quanly/public/admin/users">
                                    <i class="fas fa-users"></i> 
                                    <span class="ms-2">Quản lý Tài khoản</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'reports' ? 'active' : '' ?>" href="/Quanly/public/admin/reports">
                                    <i class="fas fa-chart-bar"></i> 
                                    <span class="ms-2">Báo cáo</span>
                                </a>
                            </li>
                            <!-- Cài đặt ẩn tạm thời
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'settings' ? 'active' : '' ?>" href="/Quanly/public/admin/settings">
                                    <i class="fas fa-cog"></i> 
                                    <span class="ms-2">Cài đặt</span>
                                </a>
                            </li>
                            -->
                        </ul>
                    </div>
                </nav>
            <?php endif; ?>

            <!-- Mobile Offcanvas Sidebar -->
            <?php if (!isset($hideSidebar) || !$hideSidebar): ?>
                <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="sidebarOffcanvas">
                    <div class="offcanvas-header bg-primary text-white">
                        <h5 class="offcanvas-title">
                            <i class="fas fa-utensils"></i> Menu
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
                    </div>
                    <div class="offcanvas-body bg-primary">
                        <ul class="nav flex-column">
                            <!-- Dashboard ẩn tạm thời
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'dashboard' ? 'active' : '' ?>" href="/Quanly/public/admin/dashboard">
                                    <i class="fas fa-tachometer-alt"></i> Dashboard
                                </a>
                            </li>
                            -->
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'menu' ? 'active' : '' ?>" href="/Quanly/public/admin/menu">
                                    <i class="fas fa-utensils"></i> Quản lý Món ăn
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'categories' ? 'active' : '' ?>" href="/Quanly/public/admin/categories">
                                    <i class="fas fa-list"></i> 
                                    <span class="ms-2">Quản lý Danh mục</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'tables' ? 'active' : '' ?>" href="/Quanly/public/admin/tables">
                                    <i class="fas fa-table"></i> Quản lý Bàn
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'orders' ? 'active' : '' ?>" href="/Quanly/public/admin/orders">
                                    <i class="fas fa-shopping-cart"></i> Quản lý Đơn hàng
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'users' ? 'active' : '' ?>" href="/Quanly/public/admin/users">
                                    <i class="fas fa-users"></i> Quản lý Tài khoản
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'reports' ? 'active' : '' ?>" href="/Quanly/public/admin/reports">
                                    <i class="fas fa-chart-bar"></i> Báo cáo
                                </a>
                            </li>
                            <!-- Cài đặt ẩn tạm thời
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage ?? '') === 'settings' ? 'active' : '' ?>" href="/Quanly/public/admin/settings">
                                    <i class="fas fa-cog"></i> Cài đặt
                                </a>
                            </li>
                            -->
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Main Content -->
            <main class="col-lg-10 ms-sm-auto main-content">
                <div class="container-fluid p-3 p-md-4">
                <!-- Toast Notification -->
                <div class="position-fixed top-0 end-0 p-3" style="z-index: 11">
                    <div id="successToast" class="toast align-items-center text-white bg-success border-0" role="alert">
                        <div class="d-flex">
                            <div class="toast-body"></div>
                            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                        </div>
                    </div>
                </div>

                <!-- Loader -->
                <div id="loader" class="loader" style="display: none;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>

                    <!-- Page Content -->
                    <?= $content ?? '' ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- API Config -->
    <script src="/Quanly/public/js/api-config.js"></script>
    
    <!-- Common Dashboard JS -->
    <script src="/Quanly/public/js/dashboard.js"></script>
    
    <!-- Additional JS -->
    <?php if (isset($additionalJS)): ?>
        <?php foreach ($additionalJS as $js): ?>
            <script src="<?= $js ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>

    <script>
        // Responsive sidebar toggle
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebarOffcanvas = new bootstrap.Offcanvas(document.getElementById('sidebarOffcanvas'));
            
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    sidebarOffcanvas.show();
                });
            }
            
            // Auto close offcanvas when clicking nav links on mobile
            const offcanvasNavLinks = document.querySelectorAll('#sidebarOffcanvas .nav-link');
            offcanvasNavLinks.forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth < 992) {
                        sidebarOffcanvas.hide();
                    }
                });
            });
        });

        // Logout function
        async function logout() {
            if (!confirm('Bạn có chắc muốn đăng xuất?')) {
                return;
            }

            try {
                await APIClient.post(API.AUTH.LOGOUT, {});
            } catch (error) {
                console.error('Logout error:', error);
            } finally {
                window.location.href = '/Quanly/public/login';
            }
        }
    </script>
</body>
</html>
