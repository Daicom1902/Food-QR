<?php
/**
 * Customer Menu View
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
$title = 'Đặt món - ' . $restaurantName;
$additionalCSS = [];
$additionalJS = ['/Quanly/public/js/customer_user.js'];

$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$baseUri = rtrim(dirname($scriptName), '/\\');
if ($baseUri === '.' || $baseUri === DIRECTORY_SEPARATOR) {
    $baseUri = '';
}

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
<div class="container">
    <div class="menu-header-sticky">
        <?php if (!empty($tableNumber)): ?>
            <div class="table-info">
                <strong>Bàn số: <?= htmlspecialchars($tableNumber, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($warningMessage)): ?>
            <div class="table-warning alert alert-warning alert-dismissible fade show" role="alert">
                ⚠️ <?= htmlspecialchars($warningMessage, ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <h1 class="menu-title">Thực Đơn Nhà Hàng</h1>
        <div class="menu-controls">
            <div class="category-filter" id="categoryFilter">
                <button class="btn btn-outline-primary active" data-category="all">Tất cả</button>
            </div>
            <div class="cart-summary">
                <button class="btn btn-success ms-3" data-bs-toggle="modal" data-bs-target="#cartModal">
                    <i class="fas fa-shopping-cart me-2"></i>Xem giỏ hàng
                    <span class="cart-count" id="cartSummaryBadge">0</span>
                </button>
                <a href="/Quanly/public/customer/customerorderform?table=<?= urlencode($tableNumber ?? '') ?>" 
                   class="btn btn-primary ms-2">
                    <i class="fas fa-history me-2"></i>Phiếu đặt món
                </a>
            </div>
        </div>
    </div>

    <div id="menu-loading" class="text-center py-4">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Đang tải...</span>
        </div>
        <p class="mt-2">Đang tải thực đơn...</p>
    </div>
    <div id="menu-grid" class="menu-grid" style="display: none;"></div>
    <div id="menu-empty" class="text-center py-4" style="display: none;">
        <p class="text-muted">Không có món ăn nào.</p>
    </div>
</div>

<div class="modal fade" id="cartModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-shopping-cart me-2"></i>Giỏ hàng của bạn</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Món</th>
                                <th width="120">Số lượng</th>
                                <th width="130">Đơn giá</th>
                                <th width="130">Thành tiền</th>
                                <th width="60"></th>
                            </tr>
                        </thead>
                        <tbody id="cartItemsBody">
                            <tr>
                                <td colspan="5" class="text-center text-muted">Giỏ hàng trống</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="text-end mt-3">
                    <h5 class="mt-3">Tổng: <span class="text-success" id="cartTotal">0 ₫</span></h5>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" onclick="clearCart()">Xóa hết</button>
                <button type="button" class="btn btn-success" onclick="placeOrder()">Gửi yêu cầu</button>
            </div>
        </div>
    </div>
</div>



<style>
/* CSS cho chỉ menu-grid có thể scroll */
.menu-header-sticky {
    position: sticky;
    top: 0;
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(10px);
    z-index: 100;
    padding: 15px 0;
    border-bottom: 1px solid #e9ecef;
    margin-bottom: 2px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

/* Đảm bảo thông tin bàn luôn hiển thị */
.menu-header-sticky .table-info {
    margin: 0 auto 10px auto;
    display: block;
    position: relative;
    z-index: 101;
}

.menu-grid {
    max-height: 70vh;
    overflow-y: auto;
    padding: 15px;
    scroll-behavior: smooth;
}

/* Ẩn scrollbar nhưng vẫn giữ chức năng scroll */
.menu-grid::-webkit-scrollbar {
    width: 0px;
    background: transparent;
}

.menu-grid {
    scrollbar-width: none; /* Firefox */
    -ms-overflow-style: none; /* IE and Edge */
}

/* Đảm bảo các phần khác không scroll */
#menu-loading, #menu-empty {
    max-height: 70vh;
    overflow-y: auto;
}

/* Modal cart styles */
.modal .item-note-input {
    width: 100%;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    padding: 6px 10px;
    font-size: 0.85rem;
    color: #495057;
    background-color: #f8f9fa;
    resize: vertical;
    min-height: 32px;
    transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    margin-top: 5px;
}

.modal .item-note-input:focus {
    border-color: #80bdff;
    outline: 0;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    background-color: #fff;
}

.modal .item-note-input::placeholder {
    color: #6c757d;
    font-style: italic;
    font-size: 0.8rem;
}
</style>

<script>
    window.CUSTOMER_CONTEXT = {
        tableId: <?= json_encode((int)($tableId ?? 0)) ?>,
        tableNumber: <?= json_encode($tableNumber ?? '') ?>,
        restaurant: <?= json_encode($restaurantSettings ?? []) ?>
    };
    
    // IMMEDIATELY check payment status on page load - highest priority
    (function() {
        var paymentCheckXHR = new XMLHttpRequest();
        paymentCheckXHR.open('GET', '/Quanly/public/api/customer/check-payment-status', false); // Synchronous
        paymentCheckXHR.send();
        
        if (paymentCheckXHR.status === 200) {
            var data = JSON.parse(paymentCheckXHR.responseText);
            if (data.payment_completed === true) {
                // Use replace to not save this page in history
                window.location.replace('/Quanly/public/customer/payment-completed');
            }
        }
    })();
    
    // Continuously check if payment was completed - force redirect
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
    }, 500); // Check every 0.5 second for faster response
    
    // Aggressive back button blocking
    (function() {
        // Fill history with current page
        for(let i = 0; i < 10; i++) {
            history.pushState(null, null, location.href);
        }
        
        window.addEventListener('popstate', function(event) {
            // Check payment status immediately when back is pressed
            fetch('/Quanly/public/api/customer/check-payment-status', {
                method: 'GET',
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                if (data.payment_completed === true) {
                    window.location.replace('/Quanly/public/customer/payment-completed');
                } else {
                    // Stay on current page
                    history.pushState(null, null, location.href);
                }
            })
            .catch(err => {
                // If API fails, still push state
                history.pushState(null, null, location.href);
            });
        });
    })();
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/customer.php';
?>
