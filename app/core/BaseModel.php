<?php

namespace App\Core;

/**
 * BaseModel - Lớp Model cơ sở
 * Cung cấp các phương thức CRUD cơ bản cho tất cả models
 */

abstract class BaseModel {
    protected $db;
    protected $conn;
    protected $table;
    protected $primaryKey = 'id';

    public function __construct() {
        $this->db = Database::getInstance();
        $this->conn = $this->db->getConnection();
    }

    /**
     * Lấy tất cả bản ghi
     */
    public function all($orderBy = null) {
        $sql = "SELECT * FROM {$this->table}";
        if ($orderBy) {
            $sql .= " ORDER BY {$orderBy}";
        }
        
        $result = $this->db->query($sql);
        return $this->fetchAll($result);
    }

    /**
     * Tìm bản ghi theo ID
     */
    public function find($id) {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    /**
     * Tìm bản ghi theo điều kiện
     */
    public function findBy($column, $value) {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} = ?";
        $stmt = $this->db->prepare($sql);
        
        // Xác định kiểu dữ liệu
        $type = is_int($value) ? 'i' : 's';
        $stmt->bind_param($type, $value);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    /**
     * Lấy nhiều bản ghi theo điều kiện
     */
    public function where($column, $value) {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} = ?";
        $stmt = $this->db->prepare($sql);
        
        $type = is_int($value) ? 'i' : 's';
        $stmt->bind_param($type, $value);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Thêm bản ghi mới
     */
    public function create($data) {
        $columns = array_keys($data);
        $values = array_values($data);
        
        $columnStr = implode(', ', $columns);
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        
        $sql = "INSERT INTO {$this->table} ({$columnStr}) VALUES ({$placeholders})";
        $stmt = $this->db->prepare($sql);
        
        // Bind parameters
        $types = $this->getBindTypes($values);
        $stmt->bind_param($types, ...$values);
        
        if ($stmt->execute()) {
            return $this->db->getLastInsertId();
        }
        
        return false;
    }

    /**
     * Cập nhật bản ghi
     */
    public function update($id, $data) {
        $setParts = [];
        $values = [];
        
        foreach ($data as $column => $value) {
            $setParts[] = "{$column} = ?";
            $values[] = $value;
        }
        
        $values[] = $id;
        $setStr = implode(', ', $setParts);
        
        $sql = "UPDATE {$this->table} SET {$setStr} WHERE {$this->primaryKey} = ?";
        $stmt = $this->db->prepare($sql);
        
        $types = $this->getBindTypes($values);
        $stmt->bind_param($types, ...$values);
        
        return $stmt->execute();
    }

    /**
     * Xóa bản ghi
     */
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    /**
     * Đếm số bản ghi
     */
    public function count($where = null) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        if ($where) {
            $sql .= " WHERE {$where}";
        }
        
        $result = $this->db->query($sql);
        $row = $result->fetch_assoc();
        return $row['total'];
    }

    /**
     * Thực thi câu query tùy chỉnh
     */
    protected function executeQuery($sql, $params = [], $types = '') {
        if (empty($params)) {
            return $this->db->query($sql);
        }
        
        $stmt = $this->db->prepare($sql);
        if (!empty($types)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt->get_result();
    }

    /**
     * Fetch tất cả kết quả
     */
    protected function fetchAll($result) {
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }

    /**
     * Xác định kiểu dữ liệu cho bind_param
     */
    private function getBindTypes($values) {
        $types = '';
        foreach ($values as $value) {
            if (is_int($value)) {
                $types .= 'i';
            } elseif (is_double($value)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }
        return $types;
    }

    /**
     * Escape string
     */
    protected function escape($string) {
        return $this->db->escape($string);
    }

    /**
     * Get last database error
     */
    public function getLastError() {
        return $this->conn ? $this->conn->error : 'Unknown error';
    }
}
