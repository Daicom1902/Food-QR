<?php
/**
 * Payment Completed View - Session Ended
 * Customer must scan QR code again to continue
 */
$restaurantName = $restaurantSettings['restaurant_name'] ?? 'Nhà Hàng';
$title = 'Đã Thanh Toán - ' . $restaurantName;
$additionalCSS = ['/Quanly/public/css/css/payment_completed.css'];
$additionalJS = [];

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

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php foreach ($additionalCSS as $css): ?>
        <link rel="stylesheet" href="<?= $css ?>">
    <?php endforeach; ?>
</head>
<body>
    <div class="payment-completed-page">
        <div class="completed-container">
            <div class="completed-content">
                <!-- Success Icon -->
                <div class="success-icon-wrapper">
                    <div class="success-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <!-- Main Message -->
                <h1 class="completed-title">Thanh Toán Thành Công!</h1>
                
                <div class="completed-message">
                    <p class="main-text">Cảm ơn quý khách đã sử dụng dịch vụ của chúng tôi.</p>
                    <p class="sub-text">Phiên làm việc của bàn này đã kết thúc.</p>
                </div>

                <!-- QR Code Info Box -->
                <div class="qr-info-box">
                    <div class="qr-icon">
                        <i class="fas fa-qrcode"></i>
                    </div>
                    <div class="qr-text">
                        <h3>Muốn Đặt Món Lại?</h3>
                        <p>Vui lòng quét lại mã QR trên bàn để bắt đầu phiên mới</p>
                    </div>
                </div>

                <!-- Additional Info -->
                <div class="additional-info">
                    <div class="info-item">
                        <i class="fas fa-utensils"></i>
                        <span>Chúc quý khách ngon miệng!</span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-heart"></i>
                        <span>Hẹn gặp lại quý khách!</span>
                    </div>
                </div>

                <!-- Footer Note -->
                <div class="footer-note">
                    <p><i class="fas fa-info-circle"></i> <span id="countdown-message">Vui lòng đợi <strong id="timer">60</strong> giây trước khi quét QR</span></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Get PHP variables
        var canScanQR = <?= $canScanQR ? 'true' : 'false' ?>;
        var timeElapsed = <?= $timeElapsed ?>;
        var remainingSeconds = Math.max(0, 60 - timeElapsed);
        
        // Clear all localStorage and sessionStorage
        localStorage.clear();
        sessionStorage.clear();
        
        // Countdown timer
        var timerElement = document.getElementById('timer');
        var countdownMessage = document.getElementById('countdown-message');
        
        if (!canScanQR && remainingSeconds > 0) {
            var countdown = remainingSeconds;
            var timerInterval = setInterval(function() {
                countdown--;
                if (timerElement) {
                    timerElement.textContent = countdown;
                }
                
                if (countdown <= 0) {
                    clearInterval(timerInterval);
                    if (countdownMessage) {
                        countdownMessage.innerHTML = '<i class="fas fa-check-circle"></i> Bây giờ bạn có thể quét mã QR để đặt món';
                        countdownMessage.style.color = '#10b981';
                    }
                    canScanQR = true;
                }
            }, 1000);
        } else {
            if (countdownMessage) {
                countdownMessage.innerHTML = '<i class="fas fa-check-circle"></i> Bây giờ bạn có thể quét mã QR để đặt món';
                countdownMessage.style.color = '#10b981';
            }
        }
        
        // Clear entire history and replace with payment-completed page only
        (function() {
            // Replace current entry with payment-completed
            history.replaceState(null, null, '/Quanly/public/customer/payment-completed');
            
            // Add many entries to the history to prevent going back
            for(let i = 0; i < 100; i++) {
                history.pushState(null, null, '/Quanly/public/customer/payment-completed');
            }
        })();
        
        // Intercept ALL back button attempts
        window.addEventListener('popstate', function(event) {
            // Immediately push forward again
            history.pushState(null, null, '/Quanly/public/customer/payment-completed');
            
            // Force stay on this page
            event.preventDefault();
            event.stopPropagation();
            return false;
        }, true);

        // Disable all interactions and navigation
        document.addEventListener('contextmenu', e => e.preventDefault());
        
        document.addEventListener('keydown', function(e) {
            // Disable all keyboard shortcuts
            if (e.key === 'F5' || 
                e.key === 'Escape' ||
                (e.ctrlKey && (e.key === 'r' || e.key === 'R')) || 
                (e.ctrlKey && (e.key === 'w' || e.key === 'W')) ||
                (e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight')) ||
                (e.key === 'Backspace' && !e.target.matches('input, textarea'))) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        });
        
        // Disable all clicks
        document.addEventListener('click', function(e) {
            if (e.target.tagName === 'A' || e.target.closest('a')) {
                e.preventDefault();
                return false;
            }
        });
        
        // Override window methods that could navigate away
        window.open = function() { return null; };
        
        // Block all navigation attempts
        var originalReplace = window.location.replace;
        var originalAssign = window.location.assign;
        
        window.location.replace = function(url) {
            console.log('Navigation blocked');
            return;
        };
        
        window.location.assign = function(url) {
            console.log('Navigation blocked');
            return;
        };
        
        // Periodic check to ensure we're still on the payment completed page
        setInterval(function() {
            if (!window.location.href.includes('payment-completed')) {
                // Force back to payment completed page
                originalReplace.call(window.location, '/Quanly/public/customer/payment-completed');
            }
        }, 1000);
    </script>
</body>
</html>

<?php
$content = ob_get_clean();
echo $content;
?>
