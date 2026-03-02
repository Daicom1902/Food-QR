<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Database;
use App\Models\Cart;
use App\Models\CustomerOrderForm;
use App\Models\Menu;
use App\Models\Table;

class CustomerCartController extends BaseController
{
    private Cart $cartModel;
    private Menu $menuModel;
    private Table $tableModel;

    public function __construct()
    {
        $this->cartModel = new Cart();
        $this->menuModel = new Menu();
        $this->tableModel = new Table();
    }

    public function get(): void
    {
        try {
            $tableId = (int)($this->getParam('table_id') ?? 0);
            if ($tableId <= 0) {
                $this->json(['status' => 'success', 'data' => [], 'total' => 0, 'total_items' => 0]);
                return;
            }

            $cart = $this->cartModel->findByTable($tableId);
            if (!$cart) {
                $this->json(['status' => 'success', 'data' => [], 'total' => 0, 'total_items' => 0]);
                return;
            }

            $items = $this->cartModel->getItems((int)$cart['MAGIOHANG']);
            $totals = $this->cartModel->getTotals((int)$cart['MAGIOHANG']);

            $this->json([
                'status' => 'success',
                'data' => $items,
                'total' => $totals['total'],
                'total_items' => $totals['total_items'],
                'cart_id' => (int)$cart['MAGIOHANG']
            ]);
        } catch (\Exception $e) {
            error_log('Cart API error: ' . $e->getMessage() . ' | Trace: ' . $e->getTraceAsString());
            $this->error('Internal server error: ' . $e->getMessage(), 500);
        }
    }

    public function add(): void
    {
        $payload = $this->sanitize($_POST);
        $tableId = (int)($payload['table_id'] ?? 0);
        $menuId = (int)($payload['id'] ?? 0);
        $quantity = (int)($payload['quantity'] ?? 1);

        if ($tableId <= 0 || $menuId <= 0 || $quantity <= 0) {
            $this->error('Thông tin giỏ hàng không hợp lệ', 422);
            return;
        }

        $menuItem = $this->menuModel->find($menuId);
        if (!$menuItem) {
            $this->error('Món ăn không tồn tại', 404);
            return;
        }

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $cart = $this->cartModel->findByTable($tableId);
            $cartId = $cart ? (int)$cart['MAGIOHANG'] : $this->cartModel->createCart($tableId);

            $this->cartModel->addItem($cartId, $menuId, $quantity, (float)$menuItem['GIA']);

            $totals = $this->cartModel->getTotals($cartId);
            $db->commit();

            $this->json([
                'status' => 'success',
                'message' => 'Đã thêm món vào giỏ hàng',
                'cart_id' => $cartId,
                'total' => $totals['total'],
                'total_items' => $totals['total_items']
            ]);
        } catch (\Throwable $e) {
            $db->rollback();
            $this->error($e->getMessage(), 500);
        }
    }

    public function updateQuantity(): void
    {
        $payload = $this->sanitize($_POST);
        $itemId = (int)($payload['item_id'] ?? 0);
        $quantity = (int)($payload['quantity'] ?? 0);

        if ($itemId <= 0 || $quantity < 0) {
            $this->error('Thông tin cập nhật không hợp lệ', 422);
            return;
        }

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $cartId = $this->getCartIdByItem($itemId);
            if (!$cartId) {
                throw new \RuntimeException('Không tìm thấy giỏ hàng');
            }

            $this->cartModel->updateItem($itemId, $quantity);

            if (!$this->cartModel->hasItems($cartId)) {
                $this->cartModel->deleteCart($cartId);
                $db->commit();
                $this->json(['status' => 'success', 'cart_deleted' => true]);
                return;
            }

            $totals = $this->cartModel->getTotals($cartId);
            $db->commit();

            $this->json([
                'status' => 'success',
                'total' => $totals['total'],
                'total_items' => $totals['total_items']
            ]);
        } catch (\Throwable $e) {
            $db->rollback();
            $this->error($e->getMessage(), 500);
        }
    }

    public function remove(): void
    {
        $payload = $this->sanitize($_POST);
        $itemId = (int)($payload['item_id'] ?? 0);

        if ($itemId <= 0) {
            $this->error('Item không hợp lệ', 422);
            return;
        }

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $cartId = $this->getCartIdByItem($itemId);
            if (!$cartId) {
                throw new \RuntimeException('Không tìm thấy giỏ hàng');
            }

            $this->cartModel->deleteItem($itemId);

            if (!$this->cartModel->hasItems($cartId)) {
                $this->cartModel->deleteCart($cartId);
                $db->commit();
                $this->json(['status' => 'success', 'cart_deleted' => true]);
                return;
            }

            $totals = $this->cartModel->getTotals($cartId);
            $db->commit();

            $this->json([
                'status' => 'success',
                'total' => $totals['total'],
                'total_items' => $totals['total_items']
            ]);
        } catch (\Throwable $e) {
            $db->rollback();
            $this->error($e->getMessage(), 500);
        }
    }

    public function clear(): void
    {
        $payload = $this->sanitize($_POST);
        $tableId = (int)($payload['table_id'] ?? 0);

        if ($tableId <= 0) {
            $this->error('Table không hợp lệ', 422);
            return;
        }

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $cart = $this->cartModel->findByTable($tableId);
            if ($cart) {
                $cartId = (int)$cart['MAGIOHANG'];
                $this->cartModel->clearItems($cartId);
                $this->cartModel->deleteCart($cartId);
            }
            $db->commit();

            $this->json(['status' => 'success', 'message' => 'Đã xóa giỏ hàng']);
        } catch (\Throwable $e) {
            $db->rollback();
            $this->error($e->getMessage(), 500);
        }
    }

    public function updateNote(): void
    {
        $payload = $this->sanitize($_POST);
        $itemId = (int)($payload['item_id'] ?? 0);
        $note = trim($payload['note'] ?? '');

        if ($itemId <= 0) {
            $this->error('Item ID không hợp lệ', 422);
            return;
        }

        try {
            $this->cartModel->updateItemNote($itemId, $note);
            $this->json(['status' => 'success', 'message' => 'Đã cập nhật ghi chú']);
        } catch (\Throwable $e) {
            $this->error($e->getMessage(), 500);
        }
    }

    public function submit(): void
    {
        $payload = $this->sanitize($_POST);
        $tableId = (int)($payload['table_id'] ?? 0);

        if ($tableId <= 0) {
            $this->error('Table không hợp lệ', 422);
            return;
        }

        $cart = $this->cartModel->findByTable($tableId);
        if (!$cart) {
            $this->error('Không tìm thấy giỏ hàng', 404);
            return;
        }

        $cartId = (int)$cart['MAGIOHANG'];
        $items = $this->cartModel->getItems($cartId);
        if (empty($items)) {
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
                $donhangId = (int)$existingOrder['MADONHANG'];
                $oldTotal = (float)$existingOrder['TONGTIEN'];
                $newTotal = $oldTotal + $total;
                
                $updateOrderSql = "UPDATE donhang SET TONGTIEN = ?, NGAYCAPNHAT = NOW() WHERE MADONHANG = ?";
                $updateStmt = $conn->prepare($updateOrderSql);
                if (!$updateStmt) throw new \RuntimeException('Prepare update order failed: ' . $conn->error);
                $updateStmt->bind_param('di', $newTotal, $donhangId);
                if (!$updateStmt->execute()) {
                    throw new \RuntimeException('Update donhang failed: ' . $updateStmt->error);
                }
            } else {
                // CHƯA CÓ DONHANG - Tạo mới
                $paymentStatus = 'Chờ thanh toán';
                $donSql = "INSERT INTO donhang (MABAN, TONGTIEN, TRANGTHAI, NGAYTAO) VALUES (?, ?, ?, NOW())";
                $donStmt = $conn->prepare($donSql);
                if (!$donStmt) throw new \RuntimeException('Prepare donhang failed: ' . $conn->error);
                $donStmt->bind_param('ids', $tableId, $total, $paymentStatus);
                if (!$donStmt->execute()) throw new \RuntimeException('Insert donhang failed: ' . $donStmt->error);
                $donhangId = $db->getLastInsertId();
            }

            // Insert into phieudathang với MADONHANG
            $insertSql = "INSERT INTO phieudathang (MADONHANG, MAGIOHANG, MABAN, TONGTIEN, NGAYDAT) VALUES (?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($insertSql);
            if (!$stmt) throw new \RuntimeException('Prepare failed: ' . $conn->error);
            $stmt->bind_param('iiid', $donhangId, $cartId, $tableId, $total);
            if (!$stmt->execute()) throw new \RuntimeException('Insert phieudathang failed: ' . $stmt->error);
            $orderFormId = $db->getLastInsertId();

            // Skip donhang insert - it's legacy and causes MAPHIEUDATHANG error

            // Insert each item into chitiet_pdh only
            $itemSql = "INSERT INTO chitiet_pdh (MAPHIEUDATHANG, MAMON, TENMON, SOLUONG, GIAMON, GHICHUMON) VALUES (?, ?, ?, ?, ?, ?)";
            $itemStmt = $conn->prepare($itemSql);
            if (!$itemStmt) throw new \RuntimeException('Prepare item insert failed: ' . $conn->error);
            foreach ($items as $it) {
                $menuId = (int)($it['MAMON'] ?? 0);
                $name = $it['TENMON'] ?? '';
                $qty = (int)($it['SOLUONG'] ?? 0);
                $price = (float)($it['GIAMON'] ?? $it['GIA'] ?? 0);
                $note = $it['GHICHU_MON'] ?? null;

                // Insert into chitiet_pdh
                $itemStmt->bind_param('iisids', $orderFormId, $menuId, $name, $qty, $price, $note);
                if (!$itemStmt->execute()) {
                    throw new \RuntimeException('Insert chitiet_pdh failed: ' . $itemStmt->error);
                }
            }

            // Commit and clean up cart
            $db->commit();

            // Clear cart items and cart record
            $this->cartModel->clearItems($cartId);
            $this->cartModel->deleteCart($cartId);

            $this->json([
                'status' => 'success',
                'message' => 'Đặt món thành công',
                'phieu_dat_hang_id' => $orderFormId
            ]);
        } catch (\Throwable $e) {
            $db->rollback();
            $this->error($e->getMessage(), 500);
        }
    }

    private function getCartIdByItem(int $itemId): ?int
    {
        $db = Database::getInstance()->getConnection();
        $sql = "SELECT MAGIOHANG FROM giohang_items WHERE ID = ?";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            throw new \RuntimeException('Database prepare failed: ' . $db->error);
        }
        $stmt->bind_param('i', $itemId);
        if (!$stmt->execute()) {
            throw new \RuntimeException('Database execute failed: ' . $stmt->error);
        }
        $result = $stmt->get_result();
        if (!$result) {
            throw new \RuntimeException('Database get_result failed: ' . $stmt->error);
        }
        $row = $result->fetch_assoc();
        return $row ? (int)$row['MAGIOHANG'] : null;
    }
}
