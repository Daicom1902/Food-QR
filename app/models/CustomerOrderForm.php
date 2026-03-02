<?php

namespace App\Models;

use App\Core\BaseModel;

/**
 * CustomerOrderForm Model (renamed from OrderForm) handles giohang and giohang_items tables.
 */
class CustomerOrderForm extends BaseModel {
    protected $table = 'giohang';
    protected $primaryKey = 'MAGIOHANG';

    public function findByTable(int $tableId) {
        $sessionId = (string) $tableId;
        $sql = "SELECT * FROM {$this->table} WHERE SESSION_ID = ? AND MABAN = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('si', $sessionId, $tableId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function createCart(int $tableId): int {
        $sessionId = (string) $tableId;
        $sql = "INSERT INTO {$this->table} (SESSION_ID, MABAN, TONGTIEN, NGAYTAO) VALUES (?, ?, 0, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('si', $sessionId, $tableId);
        if (!$stmt->execute()) {
            throw new \RuntimeException('Không thể tạo giỏ hàng');
        }
        return $this->db->getLastInsertId();
    }

    public function getItems(int $cartId): array {
        // Lấy MABAN từ giỏ hàng
        $cartSql = "SELECT MABAN FROM {$this->table} WHERE MAGIOHANG = ? LIMIT 1";
        $cartStmt = $this->db->prepare($cartSql);
        $cartStmt->bind_param('i', $cartId);
        $cartStmt->execute();
        $cartResult = $cartStmt->get_result();
        $cart = $cartResult->fetch_assoc();
        
        if (!$cart) {
            return [];
        }
        
        $tableId = (int)$cart['MABAN'];
        
        // Lấy các món trong giỏ hàng, loại trừ những món đã có trong phiếu đặt hàng của bàn này
        $sql = "SELECT gi.*, m.TENMON, m.ANH, m.GIA 
                FROM giohang_items gi
                JOIN menu m ON gi.MAMON = m.MAMON
                WHERE gi.MAGIOHANG = ?
                AND gi.ID NOT IN (
                    SELECT DISTINCT gi2.ID 
                    FROM giohang_items gi2
                    JOIN giohang g ON gi2.MAGIOHANG = g.MAGIOHANG
                    JOIN phieudathang pdh ON g.MABAN = pdh.MABAN
                    JOIN chitiet_pdh cp ON pdh.MAPHIEUDATHANG = cp.MAPHIEUDATHANG AND gi2.MAMON = cp.MAMON
                    WHERE gi2.MAGIOHANG = ?
                )
                ORDER BY gi.NGAYTHEM DESC";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new \RuntimeException('Database prepare failed: ' . $this->db->getConnection()->error);
        }
        $stmt->bind_param('ii', $cartId, $cartId);
        if (!$stmt->execute()) {
            throw new \RuntimeException('Database execute failed: ' . $stmt->error);
        }
        $result = $stmt->get_result();
        if (!$result) {
            throw new \RuntimeException('Database get_result failed: ' . $stmt->error);
        }
        return $this->fetchAll($result);
    }

    public function addItem(int $cartId, int $menuId, int $quantity, float $price): void {
        $sql = "SELECT ID, SOLUONG FROM giohang_items WHERE MAGIOHANG = ? AND MAMON = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ii', $cartId, $menuId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $item = $result->fetch_assoc();
            $newQty = $item['SOLUONG'] + $quantity;
            $updateSql = "UPDATE giohang_items SET SOLUONG = ? WHERE ID = ?";
            $updateStmt = $this->db->prepare($updateSql);
            $updateStmt->bind_param('ii', $newQty, $item['ID']);
            $updateStmt->execute();
        } else {
            $insertSql = "INSERT INTO giohang_items (MAGIOHANG, MAMON, SOLUONG, GIAMON, NGAYTHEM)
                          VALUES (?, ?, ?, ?, NOW())";
            $insertStmt = $this->db->prepare($insertSql);
            $insertStmt->bind_param('iiid', $cartId, $menuId, $quantity, $price);
            $insertStmt->execute();
        }
    }

    public function updateItem(int $itemId, int $quantity): void {
        if ($quantity <= 0) {
            $this->deleteItem($itemId);
            return;
        }
        $sql = "UPDATE giohang_items SET SOLUONG = ? WHERE ID = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ii', $quantity, $itemId);
        $stmt->execute();
    }

    public function updateItemNote(int $itemId, string $note): void {
        $sql = "UPDATE giohang_items SET GHICHU_MON = ? WHERE ID = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('si', $note, $itemId);
        $stmt->execute();
    }

    public function deleteItem(int $itemId): void {
        $sql = "DELETE FROM giohang_items WHERE ID = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $itemId);
        $stmt->execute();
    }

    public function clearItems(int $cartId): void {
        $sql = "DELETE FROM giohang_items WHERE MAGIOHANG = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $cartId);
        $stmt->execute();
    }

    /**
     * Xóa các món đã được order (đã vào phiếu đặt hàng) khỏi giỏ hàng
     * @param int $cartId Mã giỏ hàng
     * @return int Số lượng món đã xóa
     */
    public function removeOrderedItems(int $cartId): int {
        // Lấy MABAN từ giỏ hàng
        $cartSql = "SELECT MABAN FROM {$this->table} WHERE MAGIOHANG = ? LIMIT 1";
        $cartStmt = $this->db->prepare($cartSql);
        $cartStmt->bind_param('i', $cartId);
        $cartStmt->execute();
        $cartResult = $cartStmt->get_result();
        $cart = $cartResult->fetch_assoc();
        
        if (!$cart) {
            return 0;
        }
        
        $tableId = (int)$cart['MABAN'];
        
        // Xóa các món trong giỏ hàng mà đã có trong phiếu đặt hàng
        $sql = "DELETE gi FROM giohang_items gi
                WHERE gi.MAGIOHANG = ?
                AND EXISTS (
                    SELECT 1 
                    FROM phieudathang pdh
                    JOIN chitiet_pdh cp ON pdh.MAPHIEUDATHANG = cp.MAPHIEUDATHANG
                    WHERE pdh.MABAN = ? AND cp.MAMON = gi.MAMON
                )";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ii', $cartId, $tableId);
        $stmt->execute();
        return $stmt->affected_rows;
    }

    public function deleteCart(int $cartId): void {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $cartId);
        $stmt->execute();
    }

    public function hasItems(int $cartId): bool {
        $sql = "SELECT COUNT(*) as total FROM giohang_items WHERE MAGIOHANG = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $cartId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return ($row['total'] ?? 0) > 0;
    }

    /**
     * Kiểm tra xem món ăn đã được order (đã vào phiếu đặt hàng) chưa
     * @param int $tableId Mã bàn
     * @param int $menuId Mã món
     * @return bool True nếu món đã được order
     */
    public function isItemOrdered(int $tableId, int $menuId): bool {
        $sql = "SELECT COUNT(*) as count 
                FROM chitiet_pdh cp
                JOIN phieudathang pdh ON cp.MAPHIEUDATHANG = pdh.MAPHIEUDATHANG
                WHERE pdh.MABAN = ? AND cp.MAMON = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ii', $tableId, $menuId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return ($row['count'] ?? 0) > 0;
    }

    public function getTotals(int $cartId): array {
        try {
            $sql = "SELECT TONGTIEN FROM {$this->table} WHERE {$this->primaryKey} = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new \RuntimeException('Database prepare failed: ' . $this->db->getConnection()->error);
            }
            $stmt->bind_param('i', $cartId);
            if (!$stmt->execute()) {
                throw new \RuntimeException('Database execute failed: ' . $stmt->error);
            }
            $result = $stmt->get_result();
            if (!$result) {
                throw new \RuntimeException('Database get_result failed: ' . $stmt->error);
            }
            $row = $result->fetch_assoc();

            $countSql = "SELECT SUM(SOLUONG) as total_items FROM giohang_items WHERE MAGIOHANG = ?";
            $countStmt = $this->db->prepare($countSql);
            if (!$countStmt) {
                throw new \RuntimeException('Count query prepare failed: ' . $this->db->getConnection()->error);
            }
            $countStmt->bind_param('i', $cartId);
            if (!$countStmt->execute()) {
                throw new \RuntimeException('Count query execute failed: ' . $countStmt->error);
            }
            $countResult = $countStmt->get_result();
            if (!$countResult) {
                throw new \RuntimeException('Count query get_result failed: ' . $countStmt->error);
            }
            $countRow = $countResult->fetch_assoc();

            return [
                'total' => (float)($row['TONGTIEN'] ?? 0),
                'total_items' => (int)($countRow['total_items'] ?? 0)
            ];
        } catch (\Exception $e) {
            error_log('CustomerOrderForm getTotals error: ' . $e->getMessage());
            return [
                'total' => 0.0,
                'total_items' => 0
            ];
        }
    }
}
