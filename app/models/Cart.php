<?php

namespace App\Models;

use App\Core\BaseModel;

/**
 * Cart Model handles giohang and giohang_items tables.
 */
class Cart extends BaseModel {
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
        $sql = "SELECT gi.*, m.TENMON, m.ANH, m.GIA FROM giohang_items gi
                JOIN menu m ON gi.MAMON = m.MAMON
                WHERE gi.MAGIOHANG = ? ORDER BY gi.NGAYTHEM DESC";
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

    public function deleteItem(int $itemId): void {
        $sql = "DELETE FROM giohang_items WHERE ID = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $itemId);
        $stmt->execute();
    }

    public function updateItemNote(int $itemId, string $note): void {
        $sql = "UPDATE giohang_items SET GHICHU_MON = ? WHERE ID = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('si', $note, $itemId);
        $stmt->execute();
    }

    public function clearItems(int $cartId): void {
        $sql = "DELETE FROM giohang_items WHERE MAGIOHANG = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $cartId);
        $stmt->execute();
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

    public function getTotals(int $cartId): array {
        try {
            // TÍNH TỔNG TIỀN VÀ SỐ LƯỢNG TỪ giohang_items (không dùng TONGTIEN từ giohang)
            $sql = "SELECT 
                        COALESCE(SUM(SOLUONG * GIAMON), 0) as total,
                        COALESCE(SUM(SOLUONG), 0) as total_items
                    FROM giohang_items 
                    WHERE MAGIOHANG = ?";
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

            return [
                'total' => (float)($row['total'] ?? 0),
                'total_items' => (int)($row['total_items'] ?? 0)
            ];
        } catch (\Exception $e) {
            error_log('Cart getTotals error: ' . $e->getMessage());
            return [
                'total' => 0.0,
                'total_items' => 0
            ];
        }
    }
}
