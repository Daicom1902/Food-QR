<?php

namespace App\Models;

use App\Core\BaseModel;

/**
 * Category Model (Danh mục)
 * Quản lý dữ liệu danh mục món ăn
 */
class Category extends BaseModel {
    protected $table = 'danhmuc';
    protected $primaryKey = 'MADM';

    /**
     * Lấy tất cả danh mục
     */
    public function getAllCategories() {
        $sql = "SELECT * FROM {$this->table} ORDER BY MADM ASC";
        $result = $this->db->query($sql);
        return $this->fetchAll($result);
    }

    /**
     * Lấy danh mục kèm số lượng món
     */
    public function getCategoriesWithItemCount() {
        $sql = "SELECT d.*, COUNT(m.MAMON) as item_count 
                FROM {$this->table} d 
                LEFT JOIN menu m ON d.MADM = m.MADM 
                GROUP BY d.MADM 
                ORDER BY d.MADM ASC";
        
        $result = $this->db->query($sql);
        return $this->fetchAll($result);
    }

    /**
     * Tìm danh mục theo tên
     */
    public function findByName($name) {
        $sql = "SELECT * FROM {$this->table} WHERE TENDM = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    /**
     * Tìm ID trống nhỏ nhất
     */
    private function getNextAvailableId() {
        // Lấy tất cả ID hiện có và sắp xếp
        $sql = "SELECT MADM FROM {$this->table} ORDER BY MADM ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $existingIds = [];
        while ($row = $result->fetch_assoc()) {
            $existingIds[] = (int)$row['MADM'];
        }
        
        // Tìm ID trống nhỏ nhất
        $nextId = 1;
        foreach ($existingIds as $id) {
            if ($id != $nextId) {
                break; // Tìm thấy khoảng trống
            }
            $nextId++;
        }
        
        return $nextId;
    }

    /**
     * Tạo danh mục mới với ID tối ưu
     */
    public function createCategory($data) {
        $nextId = $this->getNextAvailableId();
        
        $sql = "INSERT INTO {$this->table} (MADM, TENDM, MOTA) VALUES (?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('iss', $nextId, $data['TENDM'], $data['MOTA']);
        
        if ($stmt->execute()) {
            return $nextId;
        }
        return false;
    }

    /**
     * Cập nhật danh mục
     */
    public function updateCategory($id, $data) {
        $sql = "UPDATE {$this->table} SET TENDM = ?, MOTA = ? WHERE MADM = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ssi', $data['TENDM'], $data['MOTA'], $id);
        return $stmt->execute();
    }

    /**
     * Xóa danh mục
     */
    public function deleteCategory($id) {
        // Kiểm tra xem có món nào thuộc danh mục này không
        $sql = "SELECT COUNT(*) as count FROM menu WHERE MADM = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['count'] > 0) {
            return false; // Không thể xóa danh mục có món
        }
        
        $sql = "DELETE FROM {$this->table} WHERE MADM = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    /**
     * Kiểm tra danh mục có tồn tại
     */
    public function exists($id) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE MADM = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['count'] > 0;
    }

    /**
     * Lấy tất cả danh mục kèm số lượng món ăn
     */
    public function getAllWithMenuCount() {
        $sql = "SELECT d.*, COUNT(m.MAMON) as menu_count 
                FROM {$this->table} d 
                LEFT JOIN menu m ON d.MADM = m.MADM 
                GROUP BY d.MADM 
                ORDER BY d.MADM ASC";
        
        $result = $this->db->query($sql);
        return $this->fetchAll($result);
    }

    /**
     * Lấy số lượng món ăn trong danh mục
     */
    public function getMenuCount($categoryId) {
        $sql = "SELECT COUNT(*) as count FROM menu WHERE MADM = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $categoryId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return (int)($row['count'] ?? 0);
    }

    /**
     * Kiểm tra tên danh mục đã tồn tại
     */
    public function nameExists($name, $excludeId = null) {
        if ($excludeId) {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE TENDM = ? AND MADM != ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('si', $name, $excludeId);
        } else {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE TENDM = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('s', $name);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['count'] > 0;
    }

    /**
     * Tìm kiếm danh mục theo từ khóa
     */
    public function search($keyword) {
        $keyword = "%{$keyword}%";
        $sql = "SELECT d.*, COUNT(m.MAMON) as menu_count 
                FROM {$this->table} d 
                LEFT JOIN menu m ON d.MADM = m.MADM 
                WHERE d.TENDM LIKE ? OR d.MOTA LIKE ?
                GROUP BY d.MADM 
                ORDER BY d.MADM ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ss', $keyword, $keyword);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }
}
