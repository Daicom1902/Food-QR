<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Database;
use App\Models\Table;
use App\Models\TablePayment;
use Exception;

class TableController extends BaseController
{
    private Table $tableModel;

    private const DEFAULT_STATUS = 'trống';
    private const STATUS_ALIASES = [
        'trong' => 'trống',
        'trống' => 'trống',
        'empty' => 'trống',
        'available' => 'trống',
        'dang su dung' => 'đang sử dụng',
        'đang sử dụng' => 'đang sử dụng',
        'in_use' => 'đang sử dụng',
        'occupied' => 'đang sử dụng',
    ];

    public function __construct()
    {
        $this->tableModel = new Table();
    }

    public function index(): void
    {
        $tables = $this->tableModel->getAllTables();
        $data = array_map(fn($table) => $this->transformTable($table), $tables);

        $this->json([
            'status' => 'success',
            'data' => $data,
            'count' => count($data)
        ]);
    }

    public function orderSummaries(): void
    {
        $summaries = $this->tableModel->getOrderSummaries();
        $payload = array_map(fn($row) => [
            'table_id' => isset($row['MABAN']) ? (int)$row['MABAN'] : null,
            'table_number' => $row['BANSO'] ?? null,
            'table_status' => $row['table_status'] ?? self::DEFAULT_STATUS,
            'order_id' => isset($row['MADONHANG']) ? (int)$row['MADONHANG'] : null,
            'order_code' => isset($row['MADONHANG']) ? '#' . $row['MADONHANG'] : null,
            'order_count' => isset($row['order_count']) ? (int)$row['order_count'] : 0,
            'total_amount' => isset($row['total_amount']) ? (float)$row['total_amount'] : 0,
            'last_updated' => $row['last_updated'] ?? null,
            'payment_status' => $row['payment_status'] === 'Đã thanh toán' ? 'Đã thanh toán' : 'Chưa thanh toán',
            'summary_status' => $row['payment_status'] === 'Đã thanh toán' ? 'Đã thanh toán' : 'Chưa thanh toán'
        ], $summaries);

        $this->success('Lấy danh sách đơn hàng', $payload);
    }

    public function show($id): void
    {
        $table = $this->tableModel->find((int)$id);
        if (!$table) {
            $this->error('Bàn không tồn tại', 404);
        }

        $this->success('Lấy thông tin bàn thành công', $this->transformTable($table));
    }

    public function store(): void
    {
        // Chỉ admin mới có thể thêm bàn
        $this->requireAdmin();
        
        $payload = $this->getRequestPayload();
        $capacity = $this->extractValue($payload, ['SUCCHUA', 'succhua', 'capacity']);

        if (!is_numeric($capacity) || (int)$capacity < 1) {
            $this->error('Sức chứa phải là một số lớn hơn 0', 422);
        }

        // Tự động tạo số bàn tiếp theo
        $tableNumber = $this->tableModel->getNextTableNumber();
        
        // ID sẽ khớp với số bàn
        $desiredId = (int)$tableNumber;
        
        // Trạng thái mặc định là trống
        $status = self::DEFAULT_STATUS;
        $qrcode = 't=' . rawurlencode($tableNumber);

        $newId = $this->tableModel->createTableWithId($desiredId, [
            'BANSO' => $tableNumber,
            'QRCODE' => $qrcode,
            'TRANGTHAI' => $status,
            'SUCCHUA' => (int)$capacity
        ]);

        if (!$newId) {
            $this->error('Không thể thêm bàn', 500);
        }

        $created = $this->tableModel->find($newId);
        $this->success('Thêm bàn thành công', $this->transformTable($created), 201);
    }

    public function update($id): void
    {
        // Chỉ admin mới có thể sửa bàn
        $this->requireAdmin();
        
        $tableId = (int)$id;
        if ($tableId <= 0) {
            $this->error('Mã bàn không hợp lệ', 422);
        }

        $table = $this->tableModel->find($tableId);
        if (!$table) {
            $this->error('Bàn không tồn tại', 404);
        }

        // Kiểm tra trạng thái bàn
        if ($table['TRANGTHAI'] === 'đang sử dụng') {
            $this->error('Không thể chỉnh sửa bàn đang được sử dụng', 400);
        }

        $payload = $this->getRequestPayload();
        $capacity = $this->extractValue($payload, ['SUCCHUA', 'succhua', 'capacity'], $table['SUCCHUA'] ?? null);

        if (!is_numeric($capacity) || (int)$capacity < 1) {
            $this->error('Sức chứa phải là một số lớn hơn 0', 422);
        }

        // Chỉ cập nhật sức chứa, giữ nguyên số bàn và trạng thái
        $updated = $this->tableModel->updateCapacity($tableId, (int)$capacity);

        if (!$updated) {
            $this->error('Không thể cập nhật bàn', 500);
        }

        $fresh = $this->tableModel->find($tableId);
        $this->success('Cập nhật bàn thành công', $this->transformTable($fresh));
    }

    public function destroy($id): void
    {
        // Chỉ admin mới có thể xóa bàn
        $this->requireAdmin();
        
        $tableId = (int)$id;
        if ($tableId <= 0) {
            $this->error('Mã bàn không hợp lệ', 422);
        }

        $table = $this->tableModel->find($tableId);
        if (!$table) {
            $this->error('Bàn không tồn tại', 404);
        }

        // Kiểm tra trạng thái bàn
        if ($table['TRANGTHAI'] === 'đang sử dụng') {
            $this->error('Không thể xóa bàn đang được sử dụng', 400);
        }

        if ($this->tableModel->hasProcessingOrders($tableId)) {
            $this->error('Không thể xóa bàn đang có đơn hàng chưa thanh toán', 409);
        }

        if (!$this->tableModel->deleteTable($tableId)) {
            $this->error('Không thể xóa bàn', 500);
        }

        $this->success('Xóa bàn thành công');
    }

    public function checkout($id): void
    {
        try {
            error_log("=== CHECKOUT START === Table ID: $id");
            
            $tableId = (int)$id;
            if ($tableId <= 0) {
                $this->error('Mã bàn không hợp lệ', 422);
                return;
            }

            $table = $this->tableModel->find($tableId);
            if (!$table) {
                $this->error('Bàn không tồn tại', 404);
                return;
            }
            
            error_log("Table found: " . json_encode($table));
        } catch (\Exception $e) {
            error_log("CHECKOUT ERROR (early): " . $e->getMessage() . "\n" . $e->getTraceAsString());
            $this->error('Lỗi: ' . $e->getMessage(), 500);
            return;
        }

        try {
            // Only get from phieudathang (we don't use donhang anymore)
            $orderFormRows = $this->tableModel->getUnpaidOrderFormsByTable($tableId);
            $orders = $orderFormRows;

            error_log("Orders found: " . count($orders));

            if (empty($orders)) {
                $this->error('Không có đơn hàng chưa thanh toán cho bàn này', 404);
                return;
            }

            // Verify all orders are completed before allowing checkout
            $incompleteOrders = array_filter($orders, fn($order) => ($order['TRANGTHAI'] ?? '') !== 'Hoàn thành');
            if (!empty($incompleteOrders)) {
                $incompleteCount = count($incompleteOrders);
                error_log("Checkout blocked: $incompleteCount orders not completed yet");
                $this->error("Còn $incompleteCount phiếu đặt hàng chưa hoàn thành. Vui lòng cập nhật trạng thái trước khi thanh toán", 422);
                return;
            }

            $totalAmount = array_reduce($orders, fn($carry, $order) => $carry + (float)($order['TONGTIEN'] ?? 0), 0);
            error_log("Total amount: $totalAmount");

            $payload = $this->getRequestPayload();
            error_log("Payload: " . json_encode($payload));
            
            $paymentMethod = trim($this->extractValue($payload, ['payment_method', 'phuong_thuc', 'method'], ''));
            $amountPaid = (float)($this->extractValue($payload, ['amount_paid', 'amount'], 0));
            $note = trim($this->extractValue($payload, ['note', 'ghi_chu'], ''));

            error_log("Payment method: $paymentMethod, Amount paid: $amountPaid");

            if ($paymentMethod === '') {
                $this->error('Phương thức thanh toán không được để trống', 422);
                return;
            }
        } catch (\Exception $e) {
            error_log("CHECKOUT ERROR (orders): " . $e->getMessage() . "\n" . $e->getTraceAsString());
            $this->error('Lỗi: ' . $e->getMessage(), 500);
            return;
        }

        // If VietQR payment, handle differently based on confirmation status
        if ($paymentMethod === 'VietQR') {
            // Check if this is confirmation request
            $confirmed = $this->extractValue($payload, ['confirmed'], false);
            
            if (!$confirmed) {
                // First request: Generate and show QR code
                $bankId = 'MB'; // MB Bank
                $accountNo = '0393306437';
                $accountName = 'Hoa Thanh Quế'; // Tên chủ tài khoản
                $amount = (int)$totalAmount;
                $description = 'Thanh toan ban ' . ($table['BANSO'] ?? $tableId);
                
                // Generate VietQR URL using VietQR API
                $vietqrUrl = "https://img.vietqr.io/image/{$bankId}-{$accountNo}-compact2.png?amount={$amount}&addInfo=" . urlencode($description);
                
                $this->success('Hiển thị mã QR VietQR', [
                    'vietqr_url' => $vietqrUrl,
                    'bank_id' => $bankId,
                    'account_no' => $accountNo,
                    'account_name' => $accountName,
                    'amount' => $amount,
                    'description' => $description
                ]);
                return;
            }
            
            // Confirmation request: Process payment completion
            $amountPaid = $totalAmount;
        }

        // If MoMo payment, process differently
        if ($paymentMethod === 'momo') {
            require_once __DIR__ . '/../models/momo_payment.php';
            
            $config = [
                'momo' => [
                    'endpoint' => 'https://test-payment.momo.vn/v2/gateway/api/create',
                    'partnerCode' => 'MOMOBKUN20180529',
                    'accessKey' => 'klm05TvNBzhg7h7j',
                    'secretKey' => 'at67qH6mk8w5Y1nAyMoYKMWACiEi2bsa',
                    'redirectUrl' => 'http://localhost/Quanly/public/api/momo/return',
                    'ipnUrl' => 'http://localhost/Quanly/public/api/momo/ipn'
                ]
            ];
            
            // Get order form IDs for reference
            $orderFormIds = array_values(array_filter(array_map(fn($order) => isset($order['MAPHIEUDATHANG']) ? (int)$order['MAPHIEUDATHANG'] : 0, $orders)));
            
            if (empty($orderFormIds)) {
                $this->error('Không tìm thấy đơn hàng', 404);
                return;
            }
            
            // Use first order form ID as reference
            $orderId = $orderFormIds[0];
            
            try {
                $momoResult = processMoMoPayment($totalAmount, $orderId, $config);
                
                if ($momoResult['success']) {
                    // Save pending transaction to session
                    if (session_status() === PHP_SESSION_NONE) {
                        session_start();
                    }
                    
                    // Already have orderFormIds from above
                    $_SESSION['pending_momo_payment'] = [
                        'table_id' => $tableId,
                        'order_form_ids' => $orderFormIds,
                        'amount' => $totalAmount,
                        'note' => $note
                    ];
                    
                    $this->success('Chuyển hướng đến trang thanh toán MoMo', [
                        'momo_pay_url' => $momoResult['momo_url']
                    ]);
                    return;
                } else {
                    $this->error($momoResult['message'] ?? 'Không thể tạo thanh toán MoMo', 500);
                    return;
                }
            } catch (Exception $e) {
                error_log("MoMo Payment Error: " . $e->getMessage());
                $this->error('Lỗi khi xử lý thanh toán MoMo: ' . $e->getMessage(), 500);
                return;
            }
        }

        if ($amountPaid <= 0) {
            $this->error('Số tiền thanh toán không hợp lệ', 422);
            return;
        }

        if ($amountPaid < $totalAmount) {
            $this->error('Số tiền khách đưa phải lớn hơn hoặc bằng tổng đơn', 422);
            return;
        }

        // Only process phieudathang (no donhang)
        $orderFormIds = array_values(array_filter(array_map(fn($row) => isset($row['MAPHIEUDATHANG']) ? (int)$row['MAPHIEUDATHANG'] : 0, $orders)));
        
        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            error_log("=== STARTING PAYMENT TRANSACTION ===");
            error_log("Table ID: $tableId, Order Form IDs: " . json_encode($orderFormIds));
            
            if (!$this->tableModel->markOrderFormsAsPaid($orderFormIds)) {
                throw new \RuntimeException('Không thể cập nhật trạng thái phiếu đặt');
            }
            error_log("✓ Order forms marked as paid");

            // Reset table to 'trống' status
            if (!$this->tableModel->resetTableAfterPayment($tableId)) {
                throw new \RuntimeException('Không thể reset bàn về trạng thái trống');
            }
            error_log("✓ Table $tableId reset to 'trống' status");

            // XÓA GIỎ HÀNG CỦA BÀN SAU KHI THANH TOÁN
            $cartModel = new \App\Models\Cart();
            $cart = $cartModel->findByTable($tableId);
            if ($cart) {
                $cartId = (int)$cart['MAGIOHANG'];
                $cartModel->clearItems($cartId); // Xóa các món trong giỏ
                $cartModel->deleteCart($cartId); // Xóa giỏ hàng
                error_log("✓ Deleted cart (ID: $cartId) for table $tableId");
            }

            $paymentModel = new TablePayment();
            
            $paymentData = [
                'MABAN' => $tableId,
                'ORDER_IDS' => json_encode([
                    'phieudathang' => $orderFormIds
                ], JSON_UNESCAPED_UNICODE),
                'TOTAL_AMOUNT' => $totalAmount,
                'AMOUNT_PAID' => $amountPaid,
                'CHANGE_AMOUNT' => max(0, $amountPaid - $totalAmount),
                'PAYMENT_METHOD' => $paymentMethod,
                'NOTE' => $note,
                'STATUS' => 'completed'
            ];
            
            error_log('Creating payment with data: ' . json_encode($paymentData));
            
            $paymentId = $paymentModel->createPayment($paymentData);

            if (!$paymentId) {
                $error = $this->tableModel->getLastError();
                error_log('Payment creation failed. DB Error: ' . $error);
                throw new \RuntimeException('Không thể lưu thông tin thanh toán: ' . $error);
            }
            
            error_log('Payment created successfully with ID: ' . $paymentId);

            error_log("✓ Payment record created with ID: $paymentId");
            error_log("=== COMMITTING TRANSACTION ===");
            
            $db->commit();
            
            error_log("=== ✓✓✓ TRANSACTION COMMITTED ✓✓✓ ===");
            
            // Verify table status after commit
            $verifyTable = $this->tableModel->find($tableId);
            error_log("VERIFY: Table status after commit: " . ($verifyTable['TRANGTHAI'] ?? 'NULL'));
            
            error_log("=== ✓✓✓ CHECKOUT SUCCESS ✓✓✓ === Table $tableId status: " . ($verifyTable['TRANGTHAI'] ?? 'UNKNOWN'));
            
            $this->json([
                'status' => 'success',
                'message' => 'Thanh toán thành công. Bàn đã được reset về trạng thái trống',
                'data' => [
                    'payment_id' => $paymentId,
                    'table_id' => $tableId,
                    'table_status' => 'trống',
                    'total_amount' => $totalAmount,
                    'amount_paid' => $amountPaid,
                    'change_amount' => max(0, $amountPaid - $totalAmount),
                    'order_count' => count($orderFormIds),
                    'payment_method' => $paymentMethod
                ]
            ]);
        } catch (\Throwable $e) {
            $db->rollback();
            error_log('Table checkout error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            $this->error('Không thể thực hiện thanh toán: ' . $e->getMessage(), 500);
        } catch (\Exception $e) {
            error_log("CHECKOUT ERROR (final): " . $e->getMessage() . "\n" . $e->getTraceAsString());
            $this->error('Lỗi không xác định: ' . $e->getMessage(), 500);
        }
    }

    private function getRequestPayload(): array
    {
        $jsonInput = $this->getInput();
        if (!empty($jsonInput)) {
            return $jsonInput;
        }

        if (!empty($_POST)) {
            return $_POST;
        }

        return [];
    }

    private function extractValue(array $data, array $keys, $default = null)
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $data)) {
                return $data[$key];
            }
        }
        return $default;
    }

    private function normalizeStatus(string $status): string
    {
        $normalized = trim(mb_strtolower($status));
        return self::STATUS_ALIASES[$normalized] ?? self::DEFAULT_STATUS;
    }

    private function transformTable(array $row): array
    {
        return [
            'maban' => isset($row['MABAN']) ? (int)$row['MABAN'] : null,
            'soban' => $row['BANSO'] ?? null,
            'qrcode' => $row['QRCODE'] ?? null,
            'trangthai' => $row['TRANGTHAI'] ?? self::DEFAULT_STATUS,
            'succhua' => isset($row['SUCCHUA']) ? (int)$row['SUCCHUA'] : null,
            'ngaytao' => $row['NGAYTAO'] ?? null,
            'ngaycapnhat' => $row['NGAYCAPNHAT'] ?? null,
        ];
    }

    /**
     * Handle MoMo payment return callback
     */
    public function momoReturn(): void
    {
        header('Content-Type: text/html; charset=utf-8');
        
        // Get MoMo callback parameters
        $partnerCode = $_GET['partnerCode'] ?? '';
        $orderId = $_GET['orderId'] ?? '';
        $requestId = $_GET['requestId'] ?? '';
        $amount = $_GET['amount'] ?? 0;
        $orderInfo = $_GET['orderInfo'] ?? '';
        $orderType = $_GET['orderType'] ?? '';
        $transId = $_GET['transId'] ?? '';
        $resultCode = $_GET['resultCode'] ?? '';
        $message = $_GET['message'] ?? '';
        $payType = $_GET['payType'] ?? '';
        $responseTime = $_GET['responseTime'] ?? '';
        $extraData = $_GET['extraData'] ?? '';
        $signature = $_GET['signature'] ?? '';
        
        // Log the callback
        error_log("MoMo Return Callback: " . json_encode($_GET));
        
        // Check if payment was successful
        if ($resultCode == '0') {
            // Payment successful - process the order
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            if (isset($_SESSION['pending_momo_payment'])) {
                $pendingPayment = $_SESSION['pending_momo_payment'];
                $tableId = $pendingPayment['table_id'];
                $orderFormIds = $pendingPayment['order_form_ids'];
                $note = $pendingPayment['note'];
                
                $db = Database::getInstance();
                $db->beginTransaction();
                
                try {
                    // Mark order forms as paid
                    if (!$this->tableModel->markOrderFormsAsPaid($orderFormIds)) {
                        throw new \RuntimeException('Không thể cập nhật trạng thái phiếu đặt');
                    }
                    
                    // Reset table to 'trống' status
                    if (!$this->tableModel->resetTableAfterPayment($tableId)) {
                        throw new \RuntimeException('Không thể reset bàn về trạng thái trống');
                    }
                    
                    error_log("MoMo Payment: Table $tableId reset to 'trống' status");
                    
                    $db->commit();
                    
                    // Clear session
                    unset($_SESSION['pending_momo_payment']);
                    
                    // Redirect to orders page with success message
                    echo '<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán thành công</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="alert alert-success text-center">
            <h4><i class="bi bi-check-circle-fill"></i> Thanh toán MoMo thành công!</h4>
            <p class="mb-2">Mã giao dịch: <strong>' . htmlspecialchars($transId) . '</strong></p>
            <p class="mb-2">Bàn số <strong>' . htmlspecialchars($tableId) . '</strong> đã được reset về trạng thái trống</p>
            <p class="text-muted">Đang chuyển về trang quản lý đơn hàng...</p>
        </div>
    </div>
    <script>
        setTimeout(function() {
            window.location.href = "/Quanly/public/admin/orders";
        }, 2000);
    </script>
</body>
</html>';
                    
                } catch (\Exception $e) {
                    $db->rollback();
                    error_log("MoMo Payment Processing Error: " . $e->getMessage());
                    
                    echo '<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lỗi xử lý thanh toán</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="alert alert-danger text-center">
            <h4>✗ Lỗi xử lý thanh toán</h4>
            <p>' . htmlspecialchars($e->getMessage()) . '</p>
            <p>Đang chuyển về trang quản lý đơn hàng...</p>
        </div>
    </div>
    <script>
        setTimeout(function() {
            window.location.href = "/Quanly/public/admin/orders";
        }, 3000);
    </script>
</body>
</html>';
                }
            } else {
                // No pending payment in session
                echo '<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán thành công</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="alert alert-success text-center">
            <h4>✓ Thanh toán MoMo thành công!</h4>
            <p>Đang chuyển về trang quản lý đơn hàng...</p>
        </div>
    </div>
    <script>
        setTimeout(function() {
            window.location.href = "/Quanly/public/admin/orders";
        }, 2000);
    </script>
</body>
</html>';
            }
        } else {
            // Payment failed
            echo '<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán thất bại</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="alert alert-warning text-center">
            <h4>⚠ Thanh toán thất bại</h4>
            <p>' . htmlspecialchars($message) . '</p>
            <p>Đang chuyển về trang quản lý đơn hàng...</p>
        </div>
    </div>
    <script>
        setTimeout(function() {
            window.location.href = "/Quanly/public/admin/orders";
        }, 3000);
    </script>
</body>
</html>';
        }
    }
}
