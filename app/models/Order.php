<?php

namespace App\Models;

use App\Core\BaseModel;

/**
 * Order Model
 * Quản lý dữ liệu đơn hàng
 */
class Order extends BaseModel {
    protected $table = 'donhang';
    protected $primaryKey = 'MADONHANG';

    /**
     * Lấy tất cả đơn hàng với thông tin bàn
     */
    public function getAllOrders() {
        $sql = "SELECT d.*, b.BANSO as table_number 
                FROM {$this->table} d 
                LEFT JOIN ban b ON d.MABAN = b.MABAN 
                ORDER BY d.NGAYTAO DESC, d.MADONHANG DESC";
        
        $result = $this->db->query($sql);
        return $this->fetchAll($result);
    }

    /**
     * Lấy đơn hàng theo bàn
     */
    public function getByTable($tableId) {
        $sql = "SELECT d.*, b.BANSO as table_number 
                FROM {$this->table} d 
                LEFT JOIN ban b ON d.MABAN = b.MABAN 
                WHERE d.MABAN = ? 
                ORDER BY d.NGAYTAO DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $tableId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Lấy đơn hàng theo trạng thái
     */
    public function getByStatus($status) {
        $sql = "SELECT d.*, b.BANSO as table_number 
                FROM {$this->table} d 
                LEFT JOIN ban b ON d.MABAN = b.MABAN 
                WHERE d.TRANGTHAI = ? 
                ORDER BY d.NGAYTAO DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $status);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Lấy chi tiết đơn hàng
     */
    public function getOrderDetails($orderId) {
        $sql = "SELECT ct.*, m.TENMON, m.ANH 
                FROM chitietdonhang ct 
                LEFT JOIN menu m ON ct.MAMON = m.MAMON 
                WHERE ct.MADONHANG = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Tạo đơn hàng mới
     */
    public function createOrder($tableId, $total = 0) {
        $sql = "INSERT INTO {$this->table} (MABAN, TRANGTHAI, TONGTIEN, NGAYTAO, NGAYCAPNHAT) 
            VALUES (?, 'Chưa thanh toán', ?, NOW(), NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('id', $tableId, $total);
        
        if ($stmt->execute()) {
            return $this->db->getLastInsertId();
        }
        
        return false;
    }

    /**
     * Thêm món vào đơn hàng
     */
    public function addOrderItem($orderId, $menuId, $quantity, $price) {
        $total = $quantity * $price;
        
        $sql = "INSERT INTO chitietdonhang (MADONHANG, MAMON, SOLUONG, DONGIA, TONGTIEN, NGAYTAO, NGAYCAPNHAT) 
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('iiidd', $orderId, $menuId, $quantity, $price, $total);
        
        return $stmt->execute();
    }

    /**
     * Tạo đơn hàng từ giỏ hàng khách và trả về mã đơn
     */
    public function createCustomerOrder(int $tableId, array $cartItems, float $cartTotal) {
        $orderId = $this->createOrder($tableId, $cartTotal);
        if (!$orderId) {
            throw new \RuntimeException('Không thể tạo đơn hàng');
        }

        foreach ($cartItems as $item) {
            $menuId = (int)($item['MAMON'] ?? 0);
            $quantity = (int)($item['SOLUONG'] ?? 0);
            $price = (float)($item['GIAMON'] ?? $item['GIA'] ?? 0);
            if ($menuId > 0 && $quantity > 0) {
                $this->addOrderItem($orderId, $menuId, $quantity, $price);
            }
        }

        $this->updateOrderTotal($orderId);
        return $orderId;
    }

    /**
     * Cập nhật tổng tiền đơn hàng
     */
    public function updateOrderTotal($orderId) {
        $sql = "UPDATE {$this->table} 
                SET TONGTIEN = (
                    SELECT SUM(TONGTIEN) 
                    FROM chitietdonhang 
                    WHERE MADONHANG = ?
                ), 
                NGAYCAPNHAT = NOW() 
                WHERE MADONHANG = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ii', $orderId, $orderId);
        return $stmt->execute();
    }

    /**
     * Cập nhật trạng thái đơn hàng
     */
    public function updateStatus($orderId, $status) {
        $sql = "UPDATE {$this->table} 
                SET TRANGTHAI = ?, NGAYCAPNHAT = NOW() 
                WHERE MADONHANG = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('si', $status, $orderId);
        return $stmt->execute();
    }

    /**
     * Xóa đơn hàng (và chi tiết)
     */
    public function deleteOrder($orderId) {
        // Xóa chi tiết trước
        $sql = "DELETE FROM chitietdonhang WHERE MADONHANG = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        
        // Xóa đơn hàng
        return $this->delete($orderId);
    }

    /**
     * Lấy báo cáo doanh thu theo khoảng thời gian
     */
    public function getRevenueReport($startDate, $endDate) {
        $sql = "SELECT DATE(NGAYTAO) as date, 
                       COUNT(*) as order_count, 
                       SUM(TONGTIEN) as total_revenue 
                FROM {$this->table} 
                WHERE NGAYTAO BETWEEN ? AND ? 
                GROUP BY DATE(NGAYTAO) 
                ORDER BY date DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ss', $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Lấy top món bán chạy
     */
    public function getTopSellingItems($limit = 10) {
        $sql = "SELECT m.TENMON, 
                       SUM(ct.SOLUONG) as total_quantity, 
                       SUM(ct.TONGTIEN) as total_revenue 
                FROM chitietdonhang ct 
                JOIN menu m ON ct.MAMON = m.MAMON 
                GROUP BY ct.MAMON, m.TENMON 
                ORDER BY total_quantity DESC 
                LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Tính tổng doanh thu
     */
    public function getTotalRevenue($startDate = null, $endDate = null) {
        if ($startDate && $endDate) {
            $sql = "SELECT SUM(TONGTIEN) as total 
                    FROM {$this->table} 
                    WHERE TRANGTHAI = 'completed' 
                    AND DATE(NGAYTAO) BETWEEN ? AND ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('ss', $startDate, $endDate);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $sql = "SELECT SUM(TONGTIEN) as total 
                    FROM {$this->table} 
                    WHERE TRANGTHAI = 'completed'";
            $result = $this->db->query($sql);
        }
        
        $row = $result->fetch_assoc();
        return $row['total'] ?? 0;
    }

    /**
     * Lấy đơn hàng hôm nay
     */
    public function getTodayOrders() {
        $sql = "SELECT d.*, b.BANSO as table_number 
                FROM {$this->table} d 
                LEFT JOIN ban b ON d.MABAN = b.MABAN 
                WHERE DATE(d.NGAYTAO) = CURDATE() 
                ORDER BY d.NGAYTAO DESC";
        
        $result = $this->db->query($sql);
        return $this->fetchAll($result);
    }

    /**
     * Thống kê trạng thái đơn hàng
     */
    public function getStatusStatistics() {
        $sql = "SELECT TRANGTHAI, COUNT(*) as count 
                FROM {$this->table} 
                GROUP BY TRANGTHAI";
        
        $result = $this->db->query($sql);
        $stats = [];
        while ($row = $result->fetch_assoc()) {
            $stats[$row['TRANGTHAI']] = $row['count'];
        }
        return $stats;
    }

    /**
     * Cập nhật tổng tiền đơn hàng
     */
    public function updateTotal($orderId, $total) {
        $sql = "UPDATE {$this->table} SET TONGTIEN = ?, NGAYCAPNHAT = NOW() WHERE MADONHANG = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('di', $total, $orderId);
        return $stmt->execute();
    }

    /**
     * Hủy đơn hàng
     */
    public function cancelOrder($orderId, $reason = '') {
        $sql = "UPDATE {$this->table} 
                SET TRANGTHAI = 'cancelled', 
                    GHICHU = CONCAT(GHICHU, ' [Hủy: ', ?, ']'), 
                    NGAYCAPNHAT = NOW() 
                WHERE MADONHANG = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('si', $reason, $orderId);
        return $stmt->execute();
    }

    /**
     * Lấy đơn hàng theo nhiều điều kiện
     */
    public function getOrdersWithFilters($filters = []) {
        $sql = "SELECT d.*, b.BANSO as table_number 
                FROM {$this->table} d 
                LEFT JOIN ban b ON d.MABAN = b.MABAN 
                WHERE 1=1";
        
        $params = [];
        $types = '';
        
        if (isset($filters['status'])) {
            $sql .= " AND d.TRANGTHAI = ?";
            $params[] = $filters['status'];
            $types .= 's';
        }
        
        if (isset($filters['table_id'])) {
            $sql .= " AND d.MABAN = ?";
            $params[] = $filters['table_id'];
            $types .= 'i';
        }
        
        if (isset($filters['start_date'])) {
            $sql .= " AND DATE(d.NGAYTAO) >= ?";
            $params[] = $filters['start_date'];
            $types .= 's';
        }
        
        if (isset($filters['end_date'])) {
            $sql .= " AND DATE(d.NGAYTAO) <= ?";
            $params[] = $filters['end_date'];
            $types .= 's';
        }
        
        $sql .= " ORDER BY d.NGAYTAO DESC";
        
        if (empty($params)) {
            $result = $this->db->query($sql);
            return $this->fetchAll($result);
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Lấy trung bình giá trị đơn hàng
     */
    public function getAverageOrderValue() {
        $sql = "SELECT AVG(TONGTIEN) as avg_value 
                FROM {$this->table} 
                WHERE TRANGTHAI != 'cancelled'";
        
        $result = $this->db->query($sql);
        $row = $result->fetch_assoc();
        return $row['avg_value'] ?? 0;
    }
}
