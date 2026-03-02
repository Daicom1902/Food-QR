<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\Menu;
use App\Models\Table;
use App\Models\Order;
use App\Models\RestaurantSettings;

/**
 * Controller quản lý các trang giao diện (View)
 * Xử lý việc hiển thị các trang admin và khách hàng
 */
class ViewController extends BaseController
{
    /**
     * Trang tổng quan quản trị (Dashboard)
     * Cả admin và nhân viên đều có thể xem
     */
    public function dashboard()
    {
        $this->requireStaffOrAdmin(true); // Yêu cầu quyền nhân viên hoặc admin
        require_once __DIR__ . '/../views/admin/dashboard.php';
    }

    /**
     * Trang đăng nhập
     * Hiển thị form đăng nhập cho người dùng
     */
    public function loginPage()
    {
        // Hiển thị trang đăng nhập độc lập (không cần logic controller phức tạp)
        include __DIR__ . '/../views/auth/login.php';
        exit;
    }

    /**
     * Trang quản lý thực đơn
     * Chỉ admin mới có quyền truy cập
     */
    public function menuPage()
    {
        $this->requireAdmin(true); // Yêu cầu quyền admin
        require_once __DIR__ . '/../views/admin/menu.php';
    }

    /**
     * Trang quản lý bàn ăn
     * Admin có toàn quyền, nhân viên chỉ được xem
     */
    public function tablesPage()
    {
        $this->requireStaffOrAdmin(true); // Yêu cầu quyền nhân viên hoặc admin
        // Đánh dấu nếu là nhân viên thì chỉ được xem (không chỉnh sửa)
        $viewOnly = !$this->isAdmin();
        require_once __DIR__ . '/../views/admin/tables.php';
    }

    /**
     * Trang quản lý đơn hàng
     * Cả admin và nhân viên đều có thể xem
     */
    public function ordersPage()
    {
        $this->requireStaffOrAdmin(true); // Yêu cầu quyền nhân viên hoặc admin
        require_once __DIR__ . '/../views/admin/orders.php';
    }

    /**
     * Trang quản lý người dùng
     * Chỉ admin mới có quyền truy cập
     */
    public function usersPage()
    {
        $this->requireAdmin(true); // Yêu cầu quyền admin
        require_once __DIR__ . '/../views/admin/users.php';
    }

    /**
     * Trang báo cáo thống kê
     * Chỉ admin mới có quyền truy cập
     */
    public function reportsPage()
    {
        $this->requireAdmin(true); // Yêu cầu quyền admin
        require_once __DIR__ . '/../views/admin/reports.php';
    }

    /**
     * Trang cài đặt hệ thống
     * Chỉ admin mới có quyền truy cập
     */
    public function settingsPage()
    {
        $this->requireAdmin(true); // Yêu cầu quyền admin
        require_once __DIR__ . '/../views/admin/settings.php';
    }

    /**
     * Trang quản lý danh mục món ăn
     * Chỉ admin mới có quyền truy cập
     */
    public function categoriesPage()
    {
        $this->requireAdmin(true); // Yêu cầu quyền admin
        require_once __DIR__ . '/../views/admin/categories.php';
    }

    /**
     * Trang quản lý thanh toán
     * Cả admin và nhân viên đều có quyền truy cập
     */
    public function paymentsPage()
    {
        $this->requireStaffOrAdmin(true); // Yêu cầu quyền nhân viên hoặc admin
        require_once __DIR__ . '/../views/admin/payments.php';
    }

    /**
     * Trang thực đơn cho khách hàng
     * Hiển thị danh sách món ăn có thể đặt theo bàn
     */
    public function customerMenu()
    {
        $tableNumber = $_GET['table'] ?? null;
        
        // Xác thực bàn có tồn tại không
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $tableNumberParam = trim((string)($_GET['table'] ?? ''));
        if ($tableNumberParam === '') {
            $this->renderCustomerError('Thiếu thông tin bàn');
            return;
        }

        $tableModel = new Table();
        $table = $tableModel->findByTableNumber($tableNumberParam);

        if (!$table) {
            $this->renderCustomerError('Bàn không tồn tại');
            return;
        }

        $tableId = (int)($table['MABAN'] ?? 0);
        $tableNumber = $table['BANSO'] ?? $tableNumberParam;

        $currentStatus = $table['TRANGTHAI'] ?? '';
        
        // Kiểm tra xem bàn có thanh toán gần đây không (trong vòng 1 phút)
        // Nhưng cho phép truy cập nếu người dùng đã xem thông báo thanh toán hoàn tất
        $hasSeenPayment = isset($_SESSION['payment_seen']) && $_SESSION['payment_seen'] === true;
        
        if (!$hasSeenPayment) {
            $db = \App\Core\Database::getInstance()->getConnection();
            $recentPaymentSql = "SELECT MATT_BAN, NGAYTHANHTOAN 
                                 FROM thanhtoan 
                                 WHERE MABAN = ? 
                                 AND NGAYTHANHTOAN >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
                                 ORDER BY NGAYTHANHTOAN DESC 
                                 LIMIT 1";
            $paymentStmt = $db->prepare($recentPaymentSql);
            $paymentStmt->bind_param('i', $tableId);
            $paymentStmt->execute();
            $paymentResult = $paymentStmt->get_result();
            
            if ($paymentResult->num_rows > 0 && $currentStatus === 'trống') {
                $paymentData = $paymentResult->fetch_assoc();
                $paymentTimestamp = strtotime($paymentData['NGAYTHANHTOAN']);
                
                // Bàn đã thanh toán trong vòng 1 phút - chặn truy cập
                $_SESSION['payment_completed'] = true;
                $_SESSION['payment_time'] = $paymentTimestamp;
                header('Location: /Quanly/public/customer/payment-completed');
                exit;
            }
        }
        
        // Xóa các cờ thanh toán khi bắt đầu phiên mới (sau 1 phút)
        unset($_SESSION['payment_completed']);
        unset($_SESSION['payment_time']);
        
        $_SESSION['table_id'] = $tableId;
        $_SESSION['table_number'] = $tableNumber;
        
        // Nếu bàn đang trống và không có thanh toán gần đây, đặt trạng thái đang sử dụng (khách mới)
        if ($tableId > 0 && $currentStatus === 'trống') {
            $tableModel->updateStatus($tableId, 'đang sử dụng');
            $currentStatus = 'đang sử dụng';
        }

        $restaurantSettings = (new RestaurantSettings())->getSettings();
        $cartCount = 0; // TODO: tích hợp model giỏ hàng khi API có sẵn
        $warningMessage = $currentStatus !== 'đang sử dụng'
            ? "Bàn {$tableNumber} hiện đang {$currentStatus}. Vui lòng liên hệ nhân viên."
            : '';

        require_once __DIR__ . '/../views/customer/menu.php';
    }

    /**
     * Trang giỏ hàng của khách hàng
     * Hiển thị các món đã chọn trước khi đặt hàng
     */
    public function customerCart()
    {
        // Xác thực bàn có tồn tại không
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $tableNumberParam = trim((string)($_GET['table'] ?? ''));
        if ($tableNumberParam === '') {
            $this->renderCustomerError('Thiếu thông tin bàn');
            return;
        }

        $tableModel = new Table();
        $table = $tableModel->findByTableNumber($tableNumberParam);

        if (!$table) {
            $this->renderCustomerError('Bàn không tồn tại');
            return;
        }

        $tableId = (int)($table['MABAN'] ?? 0);
        $tableNumber = $table['BANSO'] ?? $tableNumberParam;
        $currentStatus = $table['TRANGTHAI'] ?? '';
        
        // Kiểm tra xem bàn có thanh toán gần đây và chưa đủ 1 phút không
        $db = \App\Core\Database::getInstance()->getConnection();
        $recentPaymentSql = "SELECT MATT_BAN, NGAYTHANHTOAN 
                             FROM thanhtoan 
                             WHERE MABAN = ? 
                             AND NGAYTHANHTOAN >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
                             ORDER BY NGAYTHANHTOAN DESC 
                             LIMIT 1";
        $paymentStmt = $db->prepare($recentPaymentSql);
        $paymentStmt->bind_param('i', $tableId);
        $paymentStmt->execute();
        $paymentResult = $paymentStmt->get_result();
        
        if ($paymentResult->num_rows > 0 && $currentStatus === 'trống') {
            $paymentData = $paymentResult->fetch_assoc();
            $paymentTimestamp = strtotime($paymentData['NGAYTHANHTOAN']);
            
            // Bàn đã thanh toán trong vòng 1 phút - chặn truy cập
            $_SESSION['payment_completed'] = true;
            $_SESSION['payment_time'] = $paymentTimestamp;
            header('Location: /Quanly/public/customer/payment-completed');
            exit;
        }
        
        // Xóa các cờ thanh toán khi bắt đầu phiên mới (sau 1 phút)
        unset($_SESSION['payment_completed']);
        unset($_SESSION['payment_time']);
        
        $_SESSION['table_id'] = $tableId;
        $_SESSION['table_number'] = $tableNumber;
        
        $restaurantSettings = (new RestaurantSettings())->getSettings();
        $warningMessage = $currentStatus !== 'đang sử dụng'
            ? "Bàn {$tableNumber} hiện đang {$currentStatus}. Vui lòng liên hệ nhân viên."
            : '';

        require_once __DIR__ . '/../views/customer/cart.php';
    }

    /**
     * Trang phiếu đặt hàng của khách hàng
     * Hiển thị chi tiết phiếu đặt và các món đã order
     */
    public function customerOrderForm()
    {
        // Xác thực bàn có tồn tại không
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $tableNumberParam = trim((string)($_GET['table'] ?? ''));
        $orderIdParam = trim((string)($_GET['id'] ?? ''));

        // Nếu không có số bàn, cho phép tải trang khi có mã phiếu
        if ($tableNumberParam === '' && $orderIdParam === '') {
            $this->renderCustomerError('Thiếu thông tin bàn hoặc mã phiếu');
            return;
        }

        $restaurantSettings = (new RestaurantSettings())->getSettings();
        $warningMessage = '';

        if ($tableNumberParam !== '') {
            $tableModel = new Table();
            $table = $tableModel->findByTableNumber($tableNumberParam);

            if (!$table) {
                $this->renderCustomerError('Bàn không tồn tại');
                return;
            }

        $tableId = (int)$table['MABAN'];
            $tableNumber = $table['BANSO'] ?? $tableNumberParam;

            $tableId = (int)$table['MABAN'];
            $tableNumber = $table['BANSO'] ?? $tableNumberParam;
            $tableStatus = $table['TRANGTHAI'] ?? '';
            
            // Kiểm tra xem bàn có thanh toán gần đây và chưa đủ 1 phút không
            $db = \App\Core\Database::getInstance()->getConnection();
            $recentPaymentSql = "SELECT MATT_BAN, NGAYTHANHTOAN 
                                 FROM thanhtoan 
                                 WHERE MABAN = ? 
                                 AND NGAYTHANHTOAN >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
                                 ORDER BY NGAYTHANHTOAN DESC 
                                 LIMIT 1";
            $paymentStmt = $db->prepare($recentPaymentSql);
            $paymentStmt->bind_param('i', $tableId);
            $paymentStmt->execute();
            $paymentResult = $paymentStmt->get_result();
            
            if ($paymentResult->num_rows > 0 && $tableStatus === 'trống') {
                $paymentData = $paymentResult->fetch_assoc();
                $paymentTimestamp = strtotime($paymentData['NGAYTHANHTOAN']);
                
                // Bàn đã thanh toán trong vòng 1 phút - chặn truy cập
                $_SESSION['payment_completed'] = true;
                $_SESSION['payment_time'] = $paymentTimestamp;
                header('Location: /Quanly/public/customer/payment-completed');
                exit;
            }
            
            // Xóa các cờ thanh toán khi bắt đầu phiên mới (sau 1 phút)
            unset($_SESSION['payment_completed']);
            unset($_SESSION['payment_time']);

            $_SESSION['table_id'] = $tableId;
            $_SESSION['table_number'] = $tableNumber;
        } else {
            // Không có tham số bàn nhưng có order id hoặc session - sử dụng session nếu có
            $tableId = (int)($_SESSION['table_id'] ?? 0);
            $tableNumber = $_SESSION['table_number'] ?? '';
        }

        require_once __DIR__ . '/../views/customer/customerorderform.php';
    }

    /**
     * Trang thanh toán hoàn tất - Kết thúc phiên làm việc
     * Hiển thị thông báo thanh toán thành công và hướng dẫn khách hàng
     */
    public function paymentCompleted()
    {
        // Khởi động session để đặt cờ
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Đánh dấu thanh toán đã hoàn tất trong session để chặn điều hướng
        $_SESSION['payment_completed'] = true;
        
        // Kiểm tra xem đã qua 1 phút kể từ khi thanh toán chưa
        $paymentTime = $_SESSION['payment_time'] ?? 0;
        $timeElapsed = time() - $paymentTime;
        $canScanQR = $timeElapsed >= 60; // 1 phút = 60 giây
        
        // Xóa dữ liệu session của bàn để khách không thể quay lại
        unset($_SESSION['table_id']);
        unset($_SESSION['table_number']);
        
        $restaurantSettings = (new RestaurantSettings())->getSettings();
        require_once __DIR__ . '/../views/customer/payment_completed.php';
    }

    /**
     * Hiển thị trang lỗi cho khách hàng
     * @param string $message Nội dung thông báo lỗi
     */
    private function renderCustomerError(string $message): void
    {
        http_response_code(404);
        echo '<h1>Thông báo</h1>';
        echo '<p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
    }
}
