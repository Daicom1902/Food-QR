<?php

namespace App\Models;

use App\Core\BaseModel;

/**
 * RestaurantSettings Model
 * Quản lý cấu hình nhà hàng
 */
class RestaurantSettings extends BaseModel {
    protected $table = 'cauhinh_nhahang';
    protected $primaryKey = 'id';

    public function __construct() {
        parent::__construct();
        $this->ensureTableExists();
    }

    /**
     * Tạo bảng cấu hình nếu chưa tồn tại
     */
    private function ensureTableExists(): void {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                restaurant_name VARCHAR(255) NOT NULL,
                address VARCHAR(255) DEFAULT NULL,
                phone VARCHAR(50) DEFAULT NULL,
                logo VARCHAR(255) DEFAULT NULL,
                tax_rate DECIMAL(5,2) DEFAULT 0,
                service_fee DECIMAL(5,2) DEFAULT 0,
                currency VARCHAR(20) DEFAULT 'VNĐ',
                email VARCHAR(255) DEFAULT NULL,
                timezone VARCHAR(100) DEFAULT 'Asia/Ho_Chi_Minh',
                opening_hours VARCHAR(255) DEFAULT NULL,
                description TEXT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        if (!$this->conn->query($sql)) {
            throw new \RuntimeException('Không thể khởi tạo bảng cấu hình nhà hàng: ' . $this->conn->error);
        }
    }

    /**
     * Lấy cấu hình nhà hàng
     */
    public function getSettings() {
        $sql = "SELECT * FROM {$this->table} LIMIT 1";
        $result = $this->db->query($sql);
        $settings = $result->fetch_assoc();
        
        // Nếu chưa có cấu hình, tạo mặc định
        if (!$settings) {
            $this->createDefaultSettings();
            return $this->getSettings();
        }
        
        return $settings;
    }

    /**
     * Tạo cấu hình mặc định
     */
    private function createDefaultSettings() {
        $sql = "INSERT INTO {$this->table} 
                (restaurant_name, address, phone, tax_rate, service_fee, currency, logo, email, timezone, opening_hours, description) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);
        $defaultData = [
            'Nhà Hàng',
            'Địa chỉ',
            '0123456789',
            10.0,
            5.0,
            'VNĐ',
            '/Quanly/public/img/logo.png',
            '',
            'Asia/Ho_Chi_Minh',
            '08:00 - 22:00',
            'Chào mừng quý khách!'
        ];

        $stmt->bind_param(
            'sssddssssss',
            ...$defaultData
        );

        if (!$stmt->execute()) {
            throw new \RuntimeException('Không thể tạo cấu hình mặc định: ' . $stmt->error);
        }
    }

    /**
     * Cập nhật cấu hình
     */
    public function updateSettings($data) {
        // Lấy ID cấu hình hiện tại
        $current = $this->getSettings();
        
        if (!$current) {
            return false;
        }

        $fields = [];
        $params = [];
        $types = '';

        if (isset($data['restaurant_name'])) {
            $fields[] = "restaurant_name = ?";
            $params[] = $data['restaurant_name'];
            $types .= 's';
        }

        if (isset($data['address'])) {
            $fields[] = "address = ?";
            $params[] = $data['address'];
            $types .= 's';
        }

        if (isset($data['phone'])) {
            $fields[] = "phone = ?";
            $params[] = $data['phone'];
            $types .= 's';
        }

        if (isset($data['logo'])) {
            $fields[] = "logo = ?";
            $params[] = $data['logo'];
            $types .= 's';
        }

        if (isset($data['tax_rate'])) {
            $fields[] = "tax_rate = ?";
            $params[] = $data['tax_rate'];
            $types .= 'd';
        }

        if (isset($data['service_fee'])) {
            $fields[] = "service_fee = ?";
            $params[] = $data['service_fee'];
            $types .= 'd';
        }

        if (isset($data['currency'])) {
            $fields[] = "currency = ?";
            $params[] = $data['currency'];
            $types .= 's';
        }

        if (empty($fields)) {
            return false;
        }

        $params[] = $current['id'];
        $types .= 'i';

        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        return $stmt->execute();
    }

    /**
     * Khôi phục cài đặt mặc định
     */
    public function resetToDefaults() {
        $current = $this->getSettings();
        
        if (!$current) {
            return false;
        }

        $sql = "UPDATE {$this->table} 
                SET restaurant_name = 'Nhà Hàng',
                    address = 'Địa chỉ',
                    phone = '0123456789',
                    tax_rate = 10.0,
                    service_fee = 5.0,
                    currency = 'VNĐ'
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $current['id']);
        return $stmt->execute();
    }

    /**
     * Lấy giá trị cấu hình cụ thể
     */
    public function getConfig($key) {
        $settings = $this->getSettings();
        return $settings[$key] ?? null;
    }

    /**
     * Cập nhật một trường cụ thể
     */
    public function updateField($field, $value) {
        $current = $this->getSettings();
        if (!$current) {
            return false;
        }

        $allowedFields = ['restaurant_name', 'address', 'phone', 'email', 
                          'tax_rate', 'service_fee', 'currency', 'timezone', 
                          'opening_hours', 'description'];
        
        if (!in_array($field, $allowedFields)) {
            return false;
        }

        $sql = "UPDATE {$this->table} SET {$field} = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('si', $value, $current['id']);
        return $stmt->execute();
    }

    /**
     * Cập nhật thuế
     */
    public function updateTaxRate($rate) {
        if ($rate < 0 || $rate > 100) {
            return false;
        }
        return $this->updateField('tax_rate', $rate);
    }

    /**
     * Cập nhật phí phục vụ
     */
    public function updateServiceFee($fee) {
        if ($fee < 0 || $fee > 100) {
            return false;
        }
        return $this->updateField('service_fee', $fee);
    }

    /**
     * Lấy thuế và phí
     */
    public function getTaxAndFees() {
        $settings = $this->getSettings();
        return [
            'tax_rate' => $settings['tax_rate'] ?? 0,
            'service_fee' => $settings['service_fee'] ?? 0
        ];
    }

    /**
     * Tính tiền sau thuế và phí
     */
    public function calculateTotal($subtotal) {
        $settings = $this->getSettings();
        $taxRate = $settings['tax_rate'] ?? 0;
        $serviceFee = $settings['service_fee'] ?? 0;
        
        $tax = $subtotal * ($taxRate / 100);
        $service = $subtotal * ($serviceFee / 100);
        
        return [
            'subtotal' => $subtotal,
            'tax' => $tax,
            'service_fee' => $service,
            'total' => $subtotal + $tax + $service
        ];
    }

    /**
     * Validate cấu hình
     */
    public function validateSettings($data) {
        $errors = [];
        
        if (isset($data['tax_rate'])) {
            if ($data['tax_rate'] < 0 || $data['tax_rate'] > 100) {
                $errors[] = 'Thuế phải từ 0-100%';
            }
        }
        
        if (isset($data['service_fee'])) {
            if ($data['service_fee'] < 0 || $data['service_fee'] > 100) {
                $errors[] = 'Phí phục vụ phải từ 0-100%';
            }
        }
        
        if (isset($data['phone'])) {
            if (!preg_match('/^[0-9]{10,11}$/', $data['phone'])) {
                $errors[] = 'Số điện thoại không hợp lệ';
            }
        }
        
        if (isset($data['email'])) {
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Email không hợp lệ';
            }
        }
        
        return empty($errors) ? true : $errors;
    }
}
