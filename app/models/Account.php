<?php

namespace App\Models;

use App\Core\BaseModel;

/**
 * Account Model (Tài khoản)
 * Quản lý tài khoản nhân viên và admin
 */
class Account extends BaseModel {
    protected $table = 'taikhoan';
    protected $primaryKey = 'MATAIKHOAN';

    /**
     * Lấy tất cả tài khoản
     */
    public function getAllAccounts() {
        $sql = "SELECT MATAIKHOAN, TENDANGNHAP, CHUCVU, TRANGTHAI 
                FROM {$this->table} 
                ORDER BY MATAIKHOAN DESC";
        $result = $this->db->query($sql);
        return $this->fetchAll($result);
    }

    /**
     * Tìm tài khoản theo username
     */
    public function findByUsername($username) {
        $sql = "SELECT * FROM {$this->table} WHERE TENDANGNHAP = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    /**
     * Xác thực tài khoản
     */
    public function authenticate($username, $password) {
        $account = $this->findByUsername($username);
        
        if (!$account) {
            return false;
        }
        
        // Kiểm tra trạng thái tài khoản
        if ($account['TRANGTHAI'] === 'Khóa') {
            return false;
        }
        
        // Kiểm tra mật khẩu
        if ($account['MATKHAU'] === $password) {
            // Trả về thông tin tài khoản (không bao gồm mật khẩu)
            unset($account['MATKHAU']);
            return $account;
        }
        
        return false;
    }

    /**
     * Lấy danh sách quyền/phân quyền của tài khoản
     */
    public function getPermissions(int $accountId): array
    {
        $sql = "SELECT q.TENQUYEN
                FROM phanquyen pq
                JOIN quyen q ON pq.MAQUYEN = q.MAQUYEN
                WHERE pq.MATK = ?";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $accountId);
        $stmt->execute();
        $result = $stmt->get_result();

        $permissions = [];
        while ($row = $result->fetch_assoc()) {
            $permissions[] = $row['TENQUYEN'];
        }

        return $permissions;
    }

    /**
     * Tạo tài khoản mới
     */
    public function createAccount($data) {
        $sql = "INSERT INTO {$this->table} 
            (TENDANGNHAP, MATKHAU, CHUCVU, TRANGTHAI) 
            VALUES (?, ?, ?, ?)";
        
        $status = $data['TRANGTHAI'] ?? 'MỞ';

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param(
            'ssss',
            $data['TENDANGNHAP'],
            $data['MATKHAU'],
            $data['CHUCVU'],
            $status
        );
        
        if ($stmt->execute()) {
            return $this->db->getLastInsertId();
        }
        return false;
    }

    /**
     * Cập nhật tài khoản
     */
    public function updateAccount($id, $data) {
        $fields = [];
        $params = [];
        $types = '';
        
        if (isset($data['TENDANGNHAP'])) {
            $fields[] = 'TENDANGNHAP = ?';
            $params[] = $data['TENDANGNHAP'];
            $types .= 's';
        }
        
        if (isset($data['MATKHAU'])) {
            $fields[] = 'MATKHAU = ?';
            $params[] = $data['MATKHAU'];
            $types .= 's';
        }
        
        if (isset($data['CHUCVU'])) {
            $fields[] = 'CHUCVU = ?';
            $params[] = $data['CHUCVU'];
            $types .= 's';
        }
        
        if (isset($data['TRANGTHAI'])) {
            $fields[] = 'TRANGTHAI = ?';
            $params[] = $data['TRANGTHAI'];
            $types .= 's';
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $params[] = $id;
        $types .= 'i';
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE MATAIKHOAN = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }

    /**
     * Đổi mật khẩu
     */
    public function changePassword($id, $oldPassword, $newPassword) {
        // Kiểm tra mật khẩu cũ
        $account = $this->find($id);
        if (!$account || $account['MATKHAU'] !== $oldPassword) {
            return false;
        }
        
        $sql = "UPDATE {$this->table} SET MATKHAU = ? WHERE MATAIKHOAN = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('si', $newPassword, $id);
        return $stmt->execute();
    }

    /**
     * Khóa/Mở khóa tài khoản
     */
    public function toggleStatus($id) {
        $account = $this->find($id);
        if (!$account) {
            return false;
        }
        
        $newStatus = ($account['TRANGTHAI'] === 'MỞ') ? 'Khóa' : 'MỞ';
        
        $sql = "UPDATE {$this->table} SET TRANGTHAI = ? WHERE MATAIKHOAN = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('si', $newStatus, $id);
        return $stmt->execute();
    }

    /**
     * Xóa tài khoản
     */
    public function deleteAccount($id) {
        // Không cho xóa tài khoản admin chính
        $account = $this->find($id);
        if ($account && $account['TENDANGNHAP'] === 'admin') {
            return false;
        }
        
        $sql = "DELETE FROM {$this->table} WHERE MATAIKHOAN = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    /**
     * Lấy tài khoản theo chức vụ
     */
    public function getByRole($role) {
        $sql = "SELECT MATAIKHOAN, TENDANGNHAP, CHUCVU, TRANGTHAI 
                FROM {$this->table} 
                WHERE CHUCVU = ? 
                ORDER BY TENDANGNHAP";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $role);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Kiểm tra tên đăng nhập đã tồn tại
     */
    public function usernameExists($username, $excludeId = null) {
        if ($excludeId) {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE TENDANGNHAP = ? AND MATAIKHOAN != ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('si', $username, $excludeId);
        } else {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE TENDANGNHAP = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('s', $username);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['count'] > 0;
    }
}
