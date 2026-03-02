<?php

namespace App\Models;

use App\Core\BaseModel;

/**
 * OrderItem Model (Chi tiết đơn hàng)
 * Quản lý các món trong đơn hàng
 */
class OrderItem extends BaseModel {
    protected $table = 'chitietdonhang';
    protected $primaryKey = 'MADONHANG'; // Composite key

    /**
     * Lấy chi tiết đơn hàng theo mã đơn
     */
    public function getByOrderId($orderId) {
        $sql = "SELECT ct.*, m.TENMON as item_name, m.ANH as item_image 
                FROM {$this->table} ct 
                LEFT JOIN menu m ON ct.MAMON = m.MAMON 
                WHERE ct.MADONHANG = ? 
                ORDER BY ct.MAMON";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Thêm món vào đơn hàng
     */
    public function addItem($data) {
        $sql = "INSERT INTO {$this->table} 
                (MADONHANG, MAMON, SOLUONG, DONGIA, TONGTIEN, GHICHU, NGAYTAO, NGAYCAPNHAT) 
                VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param(
            'iiidds',
            $data['MADONHANG'],
            $data['MAMON'],
            $data['SOLUONG'],
            $data['DONGIA'],
            $data['TONGTIEN'],
            $data['GHICHU']
        );
        
        return $stmt->execute();
    }

    /**
     * Cập nhật số lượng món
     */
    public function updateQuantity($orderId, $itemId, $quantity) {
        $sql = "UPDATE {$this->table} 
                SET SOLUONG = ?, 
                    TONGTIEN = DONGIA * ?, 
                    NGAYCAPNHAT = NOW() 
                WHERE MADONHANG = ? AND MAMON = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('iiii', $quantity, $quantity, $orderId, $itemId);
        return $stmt->execute();
    }

    /**
     * Xóa món khỏi đơn hàng
     */
    public function removeItem($orderId, $itemId) {
        $sql = "DELETE FROM {$this->table} WHERE MADONHANG = ? AND MAMON = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ii', $orderId, $itemId);
        return $stmt->execute();
    }

    /**
     * Xóa tất cả món trong đơn hàng
     */
    public function deleteByOrderId($orderId) {
        $sql = "DELETE FROM {$this->table} WHERE MADONHANG = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $orderId);
        return $stmt->execute();
    }

    /**
     * Tính tổng tiền đơn hàng
     */
    public function calculateOrderTotal($orderId) {
        $sql = "SELECT SUM(TONGTIEN) as total FROM {$this->table} WHERE MADONHANG = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['total'] ?? 0;
    }

    /**
     * Kiểm tra món có tồn tại trong đơn hàng
     */
    public function itemExists($orderId, $itemId) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE MADONHANG = ? AND MAMON = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ii', $orderId, $itemId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['count'] > 0;
    }
}
