<?php
/**
 * Customer Cart View
 */
// Check if payment was completed - block access immediately
if (isset($_SESSION['payment_completed']) && $_SESSION['payment_completed'] === true) {
    header('Location: /Quanly/public/customer/payment-completed');
    exit;
}

$restaurantName = $restaurantSettings['restaurant_name'] ?? 'Nhà Hàng';
$title = 'Giỏ hàng - ' . $restaurantName;
$additionalCSS = [];
$additionalJS = ['/Quanly/public/js/customer_user.js'];

ob_start();
?>

<div class="container">
    <div class="cart-header-sticky">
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
        
        <div class="cart-navigation">
            <a href="/Quanly/customer/menu?table=<?= urlencode($tableNumber ?? '') ?>" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-2"></i>Quay lại thực đơn
            </a>
        </div>
    </div>

    <!-- Cart Loading State -->
    <div id="cart-loading" class="text-center py-4">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Đang tải phiếu đặt món...</span>
        </div>
        <p class="mt-2">Đang tải phiếu đặt món...</p>
    </div>

    <!-- Empty Cart State -->
    <div id="cart-empty" class="empty-cart-state" style="display: none;">
        <div class="text-center py-5">
            <i class="fas fa-shopping-cart empty-cart-icon mb-3"></i>
            <h3 class="mb-3">Phiếu đặt món trống</h3>
            <p class="text-muted mb-4">Bạn chưa thêm món ăn nào vào phiếu đặt món</p>
            <a href="/Quanly/customer/menu?table=<?= urlencode($tableNumber ?? '') ?>" class="btn btn-primary">
                <i class="fas fa-utensils me-2"></i>Xem thực đơn
            </a>
        </div>
    </div>

    <!-- Cart Items -->
    <div id="cart-content" class="cart-content" style="display: none;">
        <div class="cart-items-section">
            <h4 class="section-title">
                <i class="fas fa-list me-2"></i>Danh sách món ăn
                <span class="items-count" id="itemsCount">0 món</span>
            </h4>
            
            <div class="cart-items-container" id="cartItemsContainer">
                <!-- Cart items will be rendered here -->
            </div>
        </div>

        <!-- Order Summary -->
        <div class="order-summary-section">
            <div class="order-summary-card">
                <h4 class="section-title">
                    <i class="fas fa-calculator me-2"></i>Tổng thanh toán
                </h4>
                
                <div class="summary-details">
                    <div class="summary-row">
                        <span>Tạm tính:</span>
                        <span id="cartSubtotal">0 ₫</span>
                    </div>
                    <div class="summary-row">
                        <span>Thuế (<span id="cartTaxRate">0</span>%):</span>
                        <span id="cartTax">0 ₫</span>
                    </div>
                    <div class="summary-row">
                        <span>Phí phục vụ (<span id="cartServiceRate">0</span>%):</span>
                        <span id="cartService">0 ₫</span>
                    </div>
                    <div class="summary-divider"></div>
                    <div class="summary-row total-row">
                        <span>Tổng cộng:</span>
                        <span id="cartTotal">0 ₫</span>
                    </div>
                </div>

                <!-- Order Notes -->
                <div class="order-notes mt-4">
                    <label for="cartNotes" class="form-label">
                        <i class="fas fa-sticky-note me-2"></i>Ghi chú đơn hàng
                    </label>
                    <textarea id="cartNotes" class="form-control" rows="3" 
                              placeholder="Thêm ghi chú cho đầu bếp (ví dụ: ít cay, không hành...)"></textarea>
                </div>

                <!-- Action Buttons -->
                <div class="cart-actions mt-4">
                    <button type="button" class="btn btn-outline-danger" onclick="clearCart()">
                        <i class="fas fa-trash me-2"></i>Xóa tất cả
                    </button>
                    <button type="button" class="btn btn-success flex-grow-1" onclick="placeOrder()">
                        <i class="fas fa-paper-plane me-2"></i>Gửi yêu cầu đặt món
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Cart Specific Styles */
.cart-header-sticky {
    position: sticky;
    top: 0;
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(10px);
    z-index: 100;
    padding: 15px 0;
    border-bottom: 1px solid #e9ecef;
    margin-bottom: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.cart-navigation {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
}

.cart-title {
    color: #333;
    margin: 0;
    font-size: 1.8rem;
    font-weight: 600;
}

.table-info {
    background-color: #d1ecf1;
    border: 1px solid #bee5eb;
    color: #0c5460;
    padding: 10px 15px;
    border-radius: 8px;
    margin: 0 auto 15px auto;
    text-align: center;
    max-width: 250px;
    font-size: 1.2rem;
    font-weight: bold;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.empty-cart-state {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    margin: 20px 0;
}

.empty-cart-icon {
    font-size: 4rem;
    color: #dee2e6;
}

.cart-content {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 30px;
    margin: 20px 0;
}

.section-title {
    color: #333;
    font-size: 1.3rem;
    font-weight: 600;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.items-count {
    font-size: 0.9rem;
    color: #6c757d;
    font-weight: normal;
}

.cart-items-container {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.cart-item {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    border: 1px solid #e9ecef;
    transition: transform 0.2s, box-shadow 0.2s;
}

.cart-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.cart-item-content {
    display: grid;
    grid-template-columns: 80px 1fr auto auto;
    gap: 15px;
    align-items: center;
}

.cart-item-image {
    width: 80px;
    height: 80px;
    border-radius: 8px;
    object-fit: cover;
    border: 2px solid #e9ecef;
}

.cart-item-details h5 {
    margin: 0 0 5px 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: #333;
}

.cart-item-price {
    color: #6c757d;
    font-size: 0.9rem;
}

.quantity-controls {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #f8f9fa;
    padding: 8px 12px;
    border-radius: 25px;
    border: 1px solid #dee2e6;
}

.quantity-btn {
    background: #007bff;
    color: white;
    border: none;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.2s;
    font-size: 0.9rem;
}

.quantity-btn:hover {
    background: #0056b3;
}

.quantity-btn:disabled {
    background: #6c757d;
    cursor: not-allowed;
}

.quantity-display {
    min-width: 30px;
    text-align: center;
    font-weight: 600;
    font-size: 1.1rem;
}

.item-total {
    font-weight: 600;
    font-size: 1.1rem;
    color: #d63031;
    text-align: right;
    width: 100px;
}

.remove-item-btn {
    color: #dc3545;
    border: none;
    background: none;
    font-size: 1.2rem;
    cursor: pointer;
    padding: 5px;
    border-radius: 4px;
    transition: background 0.2s;
}

.remove-item-btn:hover {
    background: #f8d7da;
}

.cart-item-note {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid #e9ecef;
}

.item-note-input {
    width: 100%;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 10px 12px;
    font-size: 0.9rem;
    color: #495057;
    background-color: #f8f9fa;
    resize: vertical;
    min-height: 45px;
    transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
}

.item-note-input:focus {
    border-color: #80bdff;
    outline: 0;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    background-color: #fff;
}

.item-note-input::placeholder {
    color: #6c757d;
    font-style: italic;
}

.order-summary-section {
    position: sticky;
    top: 100px;
    height: fit-content;
}

.order-summary-card {
    background: white;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    border: 1px solid #e9ecef;
}

.summary-details {
    margin: 20px 0;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    font-size: 0.95rem;
}

.summary-divider {
    height: 1px;
    background: #dee2e6;
    margin: 15px 0;
}

.total-row {
    font-size: 1.2rem;
    font-weight: 600;
    color: #333;
    padding: 15px 0;
}

.cart-actions {
    display: flex;
    gap: 15px;
    align-items: center;
}

/* Responsive Design */
@media (max-width: 992px) {
    .cart-content {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .order-summary-section {
        position: static;
    }
    
    .cart-navigation {
        flex-direction: column;
        align-items: stretch;
        text-align: center;
    }
    
    .cart-title {
        font-size: 1.5rem;
    }
}

@media (max-width: 768px) {
    .cart-item-content {
        grid-template-columns: 60px 1fr;
        gap: 10px;
    }
    
    .cart-item-image {
        width: 60px;
        height: 60px;
    }
    
    .quantity-controls {
        margin-top: 10px;
        justify-self: start;
    }
    
    .item-total {
        margin-top: 10px;
        justify-self: end;
        text-align: right;
    }
    
    .remove-item-btn {
        position: absolute;
        top: 10px;
        right: 10px;
    }
    
    .cart-item {
        position: relative;
        padding: 15px;
    }
    
    .cart-actions {
        flex-direction: column;
    }
    
    .cart-actions .btn {
        width: 100%;
    }
}
</style>

<script>
    window.CUSTOMER_CONTEXT = {
        tableId: <?= json_encode((int)($tableId ?? 0)) ?>,
        tableNumber: <?= json_encode($tableNumber ?? '') ?>,
        restaurant: <?= json_encode($restaurantSettings ?? []) ?>
    };
    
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
    
    document.addEventListener('DOMContentLoaded', () => {
        fetchCartFromServer().then(() => {
            renderCart();
        });
    });
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/customer.php';
?>