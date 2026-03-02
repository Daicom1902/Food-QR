<?php

namespace App\Models;

use App\Core\BaseModel;

/**
 * Menu Model
 * Quản lý dữ liệu món ăn
 */
class Menu extends BaseModel {
    protected $table = 'menu';
    protected $primaryKey = 'MAMON';

    /**
     * Lấy tất cả món ăn có kèm tên danh mục
     */
    public function getAllWithCategory() {
        $sql = "SELECT m.*, d.TENDM as category_name 
                FROM {$this->table} m 
                LEFT JOIN danhmuc d ON m.MADM = d.MADM 
                ORDER BY m.MAMON DESC";
        
        $result = $this->db->query($sql);
        return $this->fetchAll($result);
    }

    /**
     * Lấy món ăn theo danh mục
     */
    public function getByCategory($categoryId) {
        $sql = "SELECT * FROM {$this->table} WHERE MADM = ? ORDER BY TENMON";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $categoryId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Tìm kiếm món ăn theo tên
     */
    public function search($keyword) {
        $keyword = "%{$keyword}%";
        $sql = "SELECT m.*, d.TENDM as category_name 
                FROM {$this->table} m 
                LEFT JOIN danhmuc d ON m.MADM = d.MADM 
                WHERE m.TENMON LIKE ? 
                ORDER BY m.TENMON";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $keyword);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Tạo món ăn mới
     */
    public function createMenuItem($data) {
        $sql = "INSERT INTO {$this->table} (MADM, TENMON, GIA, ANH, TRANGTHAI, NGAYTAO, NGAYCAPNHAT) 
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param(
            'isdss',
            $data['MADM'],
            $data['TENMON'],
            $data['GIA'],
            $data['ANH'],
            $data['TRANGTHAI']
        );
        
        if ($stmt->execute()) {
            return $this->db->getLastInsertId();
        }
        
        return false;
    }

    /**
     * Cập nhật món ăn
     */
    public function updateMenuItem($id, $data) {
        $sql = "UPDATE {$this->table} 
                SET MADM = ?, TENMON = ?, GIA = ?, ANH = ?, TRANGTHAI = ?, NGAYCAPNHAT = NOW() 
                WHERE MAMON = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param(
            'isdssi',
            $data['MADM'],
            $data['TENMON'],
            $data['GIA'],
            $data['ANH'],
            $data['TRANGTHAI'],
            $id
        );
        
        return $stmt->execute();
    }

    /**
     * Xóa món ăn
     */
    public function deleteMenuItem($id) {
        return $this->delete($id);
    }

    /**
     * Kiểm tra món ăn có tồn tại không
     */
    public function exists($id) {
        $result = $this->find($id);
        return $result !== null;
    }

    /**
     * Lấy món ăn phổ biến nhất
     */
    public function getPopularItems($limit = 10) {
        $sql = "SELECT m.*, COUNT(ct.MAMON) as order_count, SUM(ct.SOLUONG) as total_quantity 
                FROM {$this->table} m 
                LEFT JOIN chitietdonhang ct ON m.MAMON = ct.MAMON 
                GROUP BY m.MAMON 
                ORDER BY order_count DESC, total_quantity DESC 
                LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Lấy món ăn theo khoảng giá
     */
    public function getByPriceRange($minPrice, $maxPrice) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE GIA BETWEEN ? AND ? 
                ORDER BY GIA";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('dd', $minPrice, $maxPrice);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Cập nhật giá món ăn
     */
    public function updatePrice($id, $newPrice) {
        $sql = "UPDATE {$this->table} SET GIA = ?, NGAYCAPNHAT = NOW() WHERE MAMON = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('di', $newPrice, $id);
        return $stmt->execute();
    }

    /**
     * Lấy thống kê món ăn
     */
    public function getStatistics() {
        $sql = "SELECT 
                COUNT(*) as total_items,
                AVG(GIA) as avg_price,
                MIN(GIA) as min_price,
                MAX(GIA) as max_price
                FROM {$this->table}";
        
        $result = $this->db->query($sql);
        return $result->fetch_assoc();
    }

    /**
     * Lấy món ăn mới nhất
     */
    public function getLatestItems($limit = 10) {
        $sql = "SELECT * FROM {$this->table} 
                ORDER BY NGAYTAO DESC 
                LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Kiểm tra tên món đã tồn tại
     */
    public function nameExists($name, $excludeId = null) {
        if ($excludeId) {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE TENMON = ? AND MAMON != ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('si', $name, $excludeId);
        } else {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE TENMON = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('s', $name);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['count'] > 0;
    }

    /**
     * Lấy danh sách trạng thái duy nhất từ database
     */
    public function getUniqueStatuses() {
        $sql = "SELECT DISTINCT TRANGTHAI FROM {$this->table} 
                WHERE TRANGTHAI IS NOT NULL AND TRANGTHAI != '' 
                ORDER BY TRANGTHAI";
        
        $result = $this->db->query($sql);
        $statuses = [];
        
        while ($row = $result->fetch_assoc()) {
            if (!empty(trim($row['TRANGTHAI']))) {
                $statuses[] = trim($row['TRANGTHAI']);
            }
        }
        
        return $statuses;
    }
}
