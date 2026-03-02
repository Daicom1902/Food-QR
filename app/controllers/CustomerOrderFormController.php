<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Database;
use App\Models\CustomerOrderForm;
use Exception;

class CustomerOrderFormController extends BaseController
{
    private CustomerOrderForm $orderFormModel;
    private const STATUS_OPTIONS = ['Chờ xác nhận', 'Đang xử lý', 'Hoàn thành'];

    public function __construct()
    {
        $this->orderFormModel = new CustomerOrderForm();
    }

    /**
     * Check if payment was completed (for AJAX polling)
     */
    public function checkPaymentStatus(): void
    {
        session_start();
        
        $paymentCompleted = isset($_SESSION['payment_completed']) && $_SESSION['payment_completed'] === true;
        
        $this->success([
            'payment_completed' => $paymentCompleted,
            'payment_time' => $_SESSION['payment_time'] ?? null
        ]);
    }

    /**
     * Create an order_form from the customer's cart
     * POST params: table_id, notes (optional)
     */
    public function submit(): void
    {
        error_log('=== CART SUBMIT START ===');
        error_log('POST data: ' . json_encode($_POST));
        
        $payload = $this->sanitize($_POST);
        $tableId = (int)($payload['table_id'] ?? 0);
        $notes = trim($payload['notes'] ?? '');

        error_log("Table ID: $tableId");

        if ($tableId <= 0) {
            error_log('ERROR: Invalid table ID');
            $this->error('Table không hợp lệ', 422);
            return;
        }

        $cart = $this->orderFormModel->findByTable($tableId);
        if (!$cart) {
            error_log('ERROR: Cart not found for table ' . $tableId);
            $this->error('Không tìm thấy giỏ hàng', 404);
            return;
        }

        $cartId = (int)$cart['MAGIOHANG'];
        error_log("Cart ID: $cartId");
        
        $items = $this->orderFormModel->getItems($cartId);
        error_log('Items count: ' . count($items));
        
        if (empty($items)) {
            error_log('ERROR: Cart is empty');
            $this->error('Giỏ hàng trống', 422);
            return;
        }

        $db = Database::getInstance();
        $conn = $db->getConnection();
        $db->beginTransaction();

        try {
            // Calculate total from items to ensure correctness
            $total = 0.0;
            foreach ($items as $it) {
                $price = (float)($it['GIAMON'] ?? $it['GIA'] ?? 0);
                $qty = (int)($it['SOLUONG'] ?? 0);
                $total += $price * $qty;
            }

            // KIỂM TRA XEM BÀN ĐÃ CÓ DONHANG CHƯA THANH TOÁN CHƯA
            $checkOrderSql = "SELECT MADONHANG, TONGTIEN FROM donhang WHERE MABAN = ? AND TRANGTHAI = 'Chờ thanh toán' ORDER BY NGAYTAO DESC LIMIT 1";
            $checkStmt = $conn->prepare($checkOrderSql);
            if (!$checkStmt) throw new \RuntimeException('Prepare check order failed: ' . $conn->error);
            $checkStmt->bind_param('i', $tableId);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows > 0) {
                // ĐÃ CÓ DONHANG - Cập nhật tổng tiền
                $existingOrder = $checkResult->fetch_assoc();
                $legacyOrderId = (int)$existingOrder['MADONHANG'];
                $oldTotal = (float)$existingOrder['TONGTIEN'];
                $newTotal = $oldTotal + $total;
                
                $updateOrderSql = "UPDATE donhang SET TONGTIEN = ?, NGAYCAPNHAT = NOW() WHERE MADONHANG = ?";
                $updateStmt = $conn->prepare($updateOrderSql);
                if (!$updateStmt) throw new \RuntimeException('Prepare update order failed: ' . $conn->error);
                $updateStmt->bind_param('di', $newTotal, $legacyOrderId);
                if (!$updateStmt->execute()) {
                    throw new \RuntimeException('Update donhang failed: ' . $updateStmt->error);
                }
            } else {
                // CHƯA CÓ DONHANG - Tạo mới
                $legacyOrderSql = "INSERT INTO donhang (MABAN, TRANGTHAI, TONGTIEN, NGAYTAO, NGAYCAPNHAT)
                                    VALUES (?, 'Chờ thanh toán', ?, NOW(), NOW())";
                $legacyOrderStmt = $conn->prepare($legacyOrderSql);
                if (!$legacyOrderStmt) throw new \RuntimeException('Prepare donhang failed: ' . $conn->error);
                $legacyOrderStmt->bind_param('id', $tableId, $total);
                if (!$legacyOrderStmt->execute()) {
                    error_log('CustomerOrderForm submit - donhang insert failed: ' . $legacyOrderStmt->error);
                    throw new \RuntimeException('Insert donhang failed: ' . $legacyOrderStmt->error);
                }
                $legacyOrderId = $conn->insert_id;
            }

            // SAU ĐÓ TẠO PHIEUDATHANG VÀ LIÊN KẾT VỚI DONHANG
            $insertSql = "INSERT INTO phieudathang (MADONHANG, MAGIOHANG, MABAN, TONGTIEN, NGAYDAT) VALUES (?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($insertSql);
            if (!$stmt) throw new \RuntimeException('Prepare failed: ' . $conn->error);
            $stmt->bind_param('iiid', $legacyOrderId, $cartId, $tableId, $total);
            if (!$stmt->execute()) throw new \RuntimeException('Insert phieudathang failed: ' . $stmt->error);
            $orderFormId = $db->getLastInsertId();

            // Skip donhang insert - it's legacy table not needed

            // Insert each item into chitiet_pdh only (remove legacy chitietdonhang)
            $itemSql = "INSERT INTO chitiet_pdh (MAPHIEUDATHANG, MAMON, TENMON, SOLUONG, GIAMON, GHICHUMON) VALUES (?, ?, ?, ?, ?, ?)";
            $itemStmt = $conn->prepare($itemSql);
            if (!$itemStmt) throw new \RuntimeException('Prepare item insert failed: ' . $conn->error);

            foreach ($items as $it) {
                $menuId = (int)($it['MAMON'] ?? 0);
                $name = $it['TENMON'] ?? '';
                $qty = (int)($it['SOLUONG'] ?? 0);
                $price = (float)($it['GIAMON'] ?? $it['GIA'] ?? 0);
                $note = $it['GHICHU_MON'] ?? null;

                $itemStmt->bind_param('iisids', $orderFormId, $menuId, $name, $qty, $price, $note);
                if (!$itemStmt->execute()) {
                    error_log('CustomerOrderForm submit - chitiet_pdh insert failed: ' . $itemStmt->error);
                    throw new \RuntimeException('Insert chitiet_pdh failed: ' . $itemStmt->error);
                }
            }

            // Commit and clean up cart
            $db->commit();
            
            error_log("Order form created successfully with ID: $orderFormId");

            // Clear cart items and cart record
            $this->orderFormModel->clearItems($cartId);
            $this->orderFormModel->deleteCart($cartId);
            
            error_log('=== CART SUBMIT SUCCESS ===');

            $this->json(['status' => 'success', 'order_form_id' => $orderFormId, 'message' => 'Đặt món thành công']);
        } catch (\Throwable $e) {
            $db->rollback();
            error_log('CustomerOrderForm submit error: ' . $e->getMessage());
            $this->error('Không thể tạo phiếu đặt: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get order_form detail by id
     */
    public function get(): void
    {
        $id = (int)($this->getParam('id') ?? 0);
        if ($id <= 0) {
            $this->error('ID không hợp lệ', 422);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $sql = "SELECT * FROM phieudathang WHERE MAPHIEUDATHANG = ? LIMIT 1";
        $stmt = $db->prepare($sql);
        if (!$stmt) $this->error('Prepare failed', 500);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $order = $result->fetch_assoc();
        if (!$order) {
            $this->error('Không tìm thấy phiếu đặt', 404);
            return;
        }

        $itemsSql = "SELECT * FROM chitiet_pdh WHERE MAPHIEUDATHANG = ? ORDER BY ID";
        $itemsStmt = $db->prepare($itemsSql);
        $itemsStmt->bind_param('i', $id);
        $itemsStmt->execute();
        $itemsRes = $itemsStmt->get_result();
        $items = [];
        while ($row = $itemsRes->fetch_assoc()) $items[] = $row;

        $this->json(['status' => 'success', 'order' => $order, 'items' => $items]);
    }

    /**
     * Get all orders for a specific table
     * GET params: table (table number)
     * API công khai cho khách hàng - không cần đăng nhập
     */
    public function getTableOrders(): void
    {
        $tableNumberRaw = trim($_GET['table'] ?? '');
        
        if ($tableNumberRaw === '') {
            $this->error('Thiếu thông tin bàn', 422);
            return;
        }
        
        // Extract only the table number part (remove any special characters like :1)
        $tableNumber = preg_replace('/[^0-9].*$/', '', $tableNumberRaw);

        try {
            $db = Database::getInstance()->getConnection();
            
            // First get table ID and status from table number
            $tableSql = "SELECT MABAN, TRANGTHAI FROM ban WHERE BANSO = ?";
            $tableStmt = $db->prepare($tableSql);
            $tableStmt->bind_param('s', $tableNumber);
            $tableStmt->execute();
            $tableResult = $tableStmt->get_result();
            $table = $tableResult->fetch_assoc();
            
            if (!$table) {
                $this->error('Bàn không tồn tại', 404);
                return;
            }
            
            $tableId = (int)$table['MABAN'];
            $tableStatus = $table['TRANGTHAI'] ?? 'trống';
            
            // Chỉ lấy phiếu đặt hàng thuộc về đơn hàng CHƯA THANH TOÁN
            // Khi khách mới vào bàn, họ sẽ không thấy phiếu của khách cũ (đã thanh toán)
            $ordersSql = "SELECT 
                            pdh.MAPHIEUDATHANG as id,
                            pdh.MAPHIEUDATHANG as order_code,
                            pdh.MABAN as table_id,
                            b.BANSO as table_number,
                            pdh.TONGTIEN as total_amount,
                            pdh.NGAYDAT as created_at,
                            pdh.NGAYCAPNHAT as updated_at,
                            pdh.TRANGTHAI as status
                         FROM phieudathang pdh
                         JOIN ban b ON pdh.MABAN = b.MABAN
                         JOIN donhang dh ON pdh.MADONHANG = dh.MADONHANG
                         WHERE pdh.MABAN = ? 
                         AND dh.TRANGTHAI = 'Chờ thanh toán'
                         ORDER BY pdh.NGAYDAT DESC";
            
            $ordersStmt = $db->prepare($ordersSql);
            $ordersStmt->bind_param('i', $tableId);
            $ordersStmt->execute();
            $ordersResult = $ordersStmt->get_result();
            
            $orders = [];
            while ($order = $ordersResult->fetch_assoc()) {
                // Get items for each order
                $itemsSql = "SELECT 
                                ct.ID as id,
                                ct.TENMON as name,
                                ct.SOLUONG as quantity,
                                ct.GIAMON as price,
                                ct.THANHTIEN as total_price,
                                ct.GHICHUMON as note
                             FROM chitiet_pdh ct
                             WHERE ct.MAPHIEUDATHANG = ?
                             ORDER BY ct.ID";
                
                $itemsStmt = $db->prepare($itemsSql);
                $itemsStmt->bind_param('i', $order['id']);
                $itemsStmt->execute();
                $itemsResult = $itemsStmt->get_result();
                
                $items = [];
                while ($item = $itemsResult->fetch_assoc()) {
                    $items[] = $item;
                }
                
                $order['items'] = $items;
                $orders[] = $order;
            }
            
            // Check if payment was just completed (within last 5 minutes)
            $paymentCompleted = false;
            if (empty($orders) && $tableStatus === 'trống') {
                // Check if there's a recent payment for this table
                $recentPaymentSql = "SELECT MATT_BAN 
                                     FROM thanhtoan 
                                     WHERE MABAN = ? 
                                     AND NGAYTHANHTOAN >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                                     ORDER BY NGAYTHANHTOAN DESC 
                                     LIMIT 1";
                $paymentStmt = $db->prepare($recentPaymentSql);
                $paymentStmt->bind_param('i', $tableId);
                $paymentStmt->execute();
                $paymentResult = $paymentStmt->get_result();
                
                if ($paymentResult->num_rows > 0) {
                    // Payment was made in the last 5 minutes
                    $paymentCompleted = true;
                }
            }
            
            $this->json([
                'status' => 'success',
                'orders' => $orders,
                'table_number' => $tableNumber,
                'table_id' => $tableId,
                'table_status' => $tableStatus,
                'payment_completed' => $paymentCompleted
            ]);
            
        } catch (Exception $e) {
            error_log('CustomerOrderForm getTableOrders error: ' . $e->getMessage());
            $this->error('Lỗi hệ thống khi lấy danh sách phiếu đặt món', 500);
        }
    }

    public function updateStatus(): void
    {
        $this->requireStaffOrAdmin();
        $id = (int)($this->getParam('id') ?? 0);
        if ($id <= 0) {
            $this->error('ID không hợp lệ', 422);
            return;
        }

        $input = $this->getInput();
        $status = trim((string)($input['status'] ?? ''));

        if ($status === '' || !in_array($status, self::STATUS_OPTIONS, true)) {
            $this->error('Trạng thái không hợp lệ', 422);
            return;
        }

        error_log('CustomerOrderForm updateStatus request: ' . json_encode(['id' => $id, 'status' => $status]));

        try {
            $db = Database::getInstance();

            $checkSql = "SELECT TRANGTHAI FROM phieudathang WHERE MAPHIEUDATHANG = ? LIMIT 1";
            $checkStmt = $db->prepare($checkSql);
            $checkStmt->bind_param('i', $id);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            $order = $result ? $result->fetch_assoc() : null;
            if (!$order) {
                $this->error('Không tìm thấy phiếu đặt món', 404);
                return;
            }

            $currentStatus = $order['TRANGTHAI'] ?? '';
            $currentIndex = array_search($currentStatus, self::STATUS_OPTIONS, true);
            $targetIndex = array_search($status, self::STATUS_OPTIONS, true);
            if ($currentIndex !== false && $targetIndex !== false && $targetIndex < $currentIndex) {
                $this->error('Không thể lùi trạng thái về trước', 400);
                return;
            }

            $updateSql = "UPDATE phieudathang SET TRANGTHAI = ?, NGAYCAPNHAT = NOW() WHERE MAPHIEUDATHANG = ?";
            $updateStmt = $db->prepare($updateSql);
            $updateStmt->bind_param('si', $status, $id);

            if (!$updateStmt->execute()) {
                throw new \RuntimeException('Không thể cập nhật trạng thái: ' . $updateStmt->error);
            }

            $this->json(['status' => 'success', 'message' => 'Đã cập nhật trạng thái']);
        } catch (\Throwable $e) {
            error_log('CustomerOrderForm updateStatus error: ' . $e->getMessage());
            $this->error('Không thể cập nhật trạng thái: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Cancel an order (only if status is "Chờ xác nhận")
     * DELETE /api/customer/order-form/{id}/cancel
     */
    public function cancelOrder(): void
    {
        $id = (int)($this->getParam('id') ?? 0);
        if ($id <= 0) {
            $this->error('ID không hợp lệ', 422);
            return;
        }

        try {
            $db = Database::getInstance();
            $conn = $db->getConnection();
            
            // Check if order exists and get its status
            $checkSql = "SELECT TRANGTHAI FROM phieudathang WHERE MAPHIEUDATHANG = ? LIMIT 1";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param('i', $id);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            $order = $result->fetch_assoc();
            
            if (!$order) {
                $this->error('Không tìm thấy phiếu đặt món', 404);
                return;
            }
            
            // Only allow canceling if status is "Chờ xác nhận"
            if ($order['TRANGTHAI'] !== 'Chờ xác nhận') {
                $this->error('Chỉ có thể hủy phiếu ở trạng thái "Chờ xác nhận"', 403);
                return;
            }
            
            $db->beginTransaction();
            
            // Delete all items first
            $deleteItemsSql = "DELETE FROM chitiet_pdh WHERE MAPHIEUDATHANG = ?";
            $deleteItemsStmt = $conn->prepare($deleteItemsSql);
            $deleteItemsStmt->bind_param('i', $id);
            $deleteItemsStmt->execute();
            
            // Delete the order
            $deleteOrderSql = "DELETE FROM phieudathang WHERE MAPHIEUDATHANG = ?";
            $deleteOrderStmt = $conn->prepare($deleteOrderSql);
            $deleteOrderStmt->bind_param('i', $id);
            $deleteOrderStmt->execute();
            
            $db->commit();
            
            $this->json([
                'status' => 'success',
                'message' => 'Đã hủy phiếu đặt món thành công'
            ]);
            
        } catch (Exception $e) {
            if (isset($db)) {
                $db->rollback();
            }
            error_log('CustomerOrderForm cancelOrder error: ' . $e->getMessage());
            $this->error('Không thể hủy phiếu đặt món', 500);
        }
    }

    /**
     * Remove an item from order
     * DELETE /api/customer/order-form/{orderId}/items/{itemId}
     */
    public function removeItem(): void
    {
        $orderId = (int)($this->getParam('orderId') ?? 0);
        $itemId = (int)($this->getParam('itemId') ?? 0);
        
        if ($orderId <= 0 || $itemId <= 0) {
            $this->error('ID không hợp lệ', 422);
            return;
        }

        try {
            $db = Database::getInstance();
            $conn = $db->getConnection();
            
            // Check order status
            $checkSql = "SELECT TRANGTHAI FROM phieudathang WHERE MAPHIEUDATHANG = ? LIMIT 1";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param('i', $orderId);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            $order = $result->fetch_assoc();
            
            if (!$order) {
                $this->error('Không tìm thấy phiếu đặt món', 404);
                return;
            }
            
            if ($order['TRANGTHAI'] !== 'Chờ xác nhận') {
                $this->error('Chỉ có thể chỉnh sửa phiếu ở trạng thái "Chờ xác nhận"', 403);
                return;
            }
            
            $db->beginTransaction();
            
            // Delete the item
            $deleteItemSql = "DELETE FROM chitiet_pdh WHERE ID = ? AND MAPHIEUDATHANG = ?";
            $deleteItemStmt = $conn->prepare($deleteItemSql);
            $deleteItemStmt->bind_param('ii', $itemId, $orderId);
            $deleteItemStmt->execute();
            
            if ($deleteItemStmt->affected_rows === 0) {
                $db->rollback();
                $this->error('Không tìm thấy món trong phiếu', 404);
                return;
            }
            
            // Check if there are any items left
            $countSql = "SELECT COUNT(*) as count FROM chitiet_pdh WHERE MAPHIEUDATHANG = ?";
            $countStmt = $conn->prepare($countSql);
            $countStmt->bind_param('i', $orderId);
            $countStmt->execute();
            $countResult = $countStmt->get_result();
            $countRow = $countResult->fetch_assoc();
            
            if ($countRow['count'] == 0) {
                // No items left, delete the entire order
                $deleteOrderSql = "DELETE FROM phieudathang WHERE MAPHIEUDATHANG = ?";
                $deleteOrderStmt = $conn->prepare($deleteOrderSql);
                $deleteOrderStmt->bind_param('i', $orderId);
                $deleteOrderStmt->execute();
                
                $db->commit();
                
                $this->json([
                    'status' => 'success',
                    'message' => 'Đã xóa món và hủy phiếu (không còn món)',
                    'order_deleted' => true
                ]);
                return;
            }
            
            // Recalculate total
            $this->recalculateOrderTotal($orderId);
            
            $db->commit();
            
            $this->json([
                'status' => 'success',
                'message' => 'Đã xóa món thành công',
                'order_deleted' => false
            ]);
            
        } catch (Exception $e) {
            if (isset($db)) {
                $db->rollback();
            }
            error_log('CustomerOrderForm removeItem error: ' . $e->getMessage());
            $this->error('Không thể xóa món', 500);
        }
    }

    /**
     * Update item quantity
     * PUT /api/customer/order-form/{orderId}/items/{itemId}
     * Body: { "quantity": number }
     */
    public function updateItemQuantity(): void
    {
        $orderId = (int)($this->getParam('orderId') ?? 0);
        $itemId = (int)($this->getParam('itemId') ?? 0);
        
        if ($orderId <= 0 || $itemId <= 0) {
            $this->error('ID không hợp lệ', 422);
            return;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $quantity = (int)($input['quantity'] ?? 0);
        
        if ($quantity < 0) {
            $this->error('Số lượng không hợp lệ', 422);
            return;
        }
        
        // If quantity is 0, remove the item instead
        if ($quantity === 0) {
            $this->removeItem();
            return;
        }

        try {
            $db = Database::getInstance();
            $conn = $db->getConnection();
            
            // Check order status
            $checkSql = "SELECT TRANGTHAI FROM phieudathang WHERE MAPHIEUDATHANG = ? LIMIT 1";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param('i', $orderId);
            $checkStmt->execute();
            $result = $checkStmt->get_result();
            $order = $result->fetch_assoc();
            
            if (!$order) {
                $this->error('Không tìm thấy phiếu đặt món', 404);
                return;
            }
            
            if ($order['TRANGTHAI'] !== 'Chờ xác nhận') {
                $this->error('Chỉ có thể chỉnh sửa phiếu ở trạng thái "Chờ xác nhận"', 403);
                return;
            }
            
            $db->beginTransaction();
            
            // Get item price to recalculate THANHTIEN
            $itemSql = "SELECT GIAMON FROM chitiet_pdh WHERE ID = ? AND MAPHIEUDATHANG = ? LIMIT 1";
            $itemStmt = $conn->prepare($itemSql);
            $itemStmt->bind_param('ii', $itemId, $orderId);
            $itemStmt->execute();
            $itemResult = $itemStmt->get_result();
            $item = $itemResult->fetch_assoc();
            
            if (!$item) {
                $db->rollback();
                $this->error('Không tìm thấy món trong phiếu', 404);
                return;
            }
            
            $price = (float)$item['GIAMON'];
            $thanhtien = $price * $quantity;
            
            // Update quantity and thanhtien
            $updateSql = "UPDATE chitiet_pdh SET SOLUONG = ?, THANHTIEN = ? WHERE ID = ? AND MAPHIEUDATHANG = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param('idii', $quantity, $thanhtien, $itemId, $orderId);
            $updateStmt->execute();
            
            // Recalculate order total
            $this->recalculateOrderTotal($orderId);
            
            $db->commit();
            
            $this->json([
                'status' => 'success',
                'message' => 'Đã cập nhật số lượng thành công',
                'new_quantity' => $quantity
            ]);
            
        } catch (Exception $e) {
            if (isset($db)) {
                $db->rollback();
            }
            error_log('CustomerOrderForm updateItemQuantity error: ' . $e->getMessage());
            $this->error('Không thể cập nhật số lượng', 500);
        }
    }

    /**
     * Recalculate order total from items
     * Helper method
     */
    private function recalculateOrderTotal(int $orderId): void
    {
        $db = Database::getInstance()->getConnection();
        
        $sumSql = "SELECT SUM(THANHTIEN) as total FROM chitiet_pdh WHERE MAPHIEUDATHANG = ?";
        $sumStmt = $db->prepare($sumSql);
        $sumStmt->bind_param('i', $orderId);
        $sumStmt->execute();
        $sumResult = $sumStmt->get_result();
        $sumRow = $sumResult->fetch_assoc();
        
        $total = (float)($sumRow['total'] ?? 0);
        
        $updateSql = "UPDATE phieudathang SET TONGTIEN = ? WHERE MAPHIEUDATHANG = ?";
        $updateStmt = $db->prepare($updateSql);
        $updateStmt->bind_param('di', $total, $orderId);
        $updateStmt->execute();
    }
}
