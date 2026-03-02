<?php
/**
 * Customer Order List View - All orders for table
 */
// Check if payment was completed - block access immediately
if (isset($_SESSION['payment_completed']) && $_SESSION['payment_completed'] === true) {
    header('Location: /Quanly/public/customer/payment-completed');
    exit;
}

// Prevent caching to ensure payment check works
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

$restaurantName = $restaurantSettings['restaurant_name'] ?? 'Nhà Hàng';
$title = 'Phiếu Đặt Món - ' . $restaurantName;
$additionalCSS = [
    '/Quanly/public/css/css/customer_user.css',
    '/Quanly/public/css/customerorderform.css'
];
$additionalJS = ['/Quanly/public/js/customerorderform.js'];

// Generate base URI for assets
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$baseUri = rtrim(dirname($scriptName), '/\\');
if ($baseUri === '.' || $baseUri === DIRECTORY_SEPARATOR) {
    $baseUri = '';
}

// Logo processing
$defaultLogo = ($baseUri ?: '') . '/img/logo.png';
$logoRaw = isset($restaurantSettings['logo']) && is_string($restaurantSettings['logo'])
    ? trim(str_replace('\\', '/', $restaurantSettings['logo']))
    : '';

if ($logoRaw === '') {
    $logoPath = $defaultLogo;
} else {
    $isExternal = preg_match('#^(https?:)?//#', $logoRaw) === 1;
    $isDataUri = stripos($logoRaw, 'data:image') === 0;

    if ($isExternal || $isDataUri) {
        $logoPath = $logoRaw;
    } else {
        $normalized = ltrim($logoRaw, '/');
        $publicPos = stripos($normalized, 'public/');
        if ($publicPos !== false) {
            $normalized = substr($normalized, $publicPos + strlen('public/'));
        }
        if (stripos($normalized, 'Quanly/') === 0) {
            $normalized = substr($normalized, strlen('Quanly/'));
        }
        if ($normalized === '') {
            $logoPath = $defaultLogo;
        } else {
            if (stripos($normalized, 'img/') !== 0 && stripos($normalized, 'uploads/') !== 0) {
                $normalized = 'img/' . $normalized;
            }
            $logoPath = ($baseUri ?: '') . '/' . ltrim($normalized, '/');
        }
    }
}

ob_start();
?>

<div class="page-wrapper">
    <!-- Fixed Header -->
    <div class="fixed-header">
        <div class="container">
            <div class="page-header">
                <h2>
                    <i class="fas fa-clipboard-list"></i>
                    Phiếu Đặt Món - Bàn <span id="tableNumber"></span>
                </h2>
                <p class="page-subtitle">Danh sách tất cả phiếu đặt món của bàn này</p>
            </div>
        </div>
    </div>

    <!-- Scrollable Content -->
    <div class="scrollable-content">
        <div class="container">
            <div class="order-list-wrapper">
                <div id="ordersList" class="orders-list">
                    <div class="loading-state">
                        <div class="loading-spinner"></div>
                        <p>Đang tải danh sách phiếu đặt món...</p>
                    </div>
                </div>
            
                <div id="emptyState" class="empty-state" style="display: none;">
                    <div class="empty-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <h4>Chưa có phiếu đặt món nào</h4>
                    <p>Bàn này chưa có phiếu đặt món nào.<br>Hãy đặt món để bắt đầu!</p>
                </div>
                
                <div class="action-buttons">
                    <?php
                    // Preserve `table` query parameter when navigating back to the menu
                    $tableParam = isset($_GET['table']) ? trim($_GET['table']) : '';
                    $menuHref = '/Quanly/public/customer/menu' . ($tableParam !== '' ? '?table=' . urlencode($tableParam) : '');
                    ?>
                    <a href="<?= $menuHref ?>" class="btn-back-menu">
                        <i class="fas fa-arrow-left"></i>
                        Quay lại menu
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // IMMEDIATELY check payment status on page load
    (function() {
        var paymentCheckXHR = new XMLHttpRequest();
        paymentCheckXHR.open('GET', '/Quanly/public/api/customer/check-payment-status', false);
        paymentCheckXHR.send();
        
        if (paymentCheckXHR.status === 200) {
            var data = JSON.parse(paymentCheckXHR.responseText);
            if (data.payment_completed === true) {
                window.location.replace('/Quanly/public/customer/payment-completed');
            }
        }
    })();
    
    // Continuously check if payment was completed
    setInterval(function() {
        fetch('/Quanly/public/api/customer/check-payment-status', {
            method: 'GET',
            credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
            if (data.payment_completed === true) {
                window.location.replace('/Quanly/public/customer/payment-completed');
            }
        })
        .catch(err => console.log('Payment check error:', err));
    }, 500);
    
    // Aggressive back button blocking
    (function() {
        for(let i = 0; i < 10; i++) {
            history.pushState(null, null, location.href);
        }
        
        window.addEventListener('popstate', function(event) {
            fetch('/Quanly/public/api/customer/check-payment-status', {
                method: 'GET',
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                if (data.payment_completed === true) {
                    window.location.replace('/Quanly/public/customer/payment-completed');
                } else {
                    history.pushState(null, null, location.href);
                }
            })
            .catch(err => {
                history.pushState(null, null, location.href);
            });
        });
    })();
</script>

<?php
$content = ob_get_clean();
include dirname(__DIR__) . '/layouts/customer.php';
?>
