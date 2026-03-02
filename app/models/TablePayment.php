<?php

namespace App\Models;

use App\Core\BaseModel;

/**
 * Model xử lý thanh toán cho bàn
 * Quản lý thông tin thanh toán của bàn trong nhà hàng
 */
class TablePayment extends BaseModel {
    protected $table = 'thanhtoan'; // Tên bảng trong database
    protected $primaryKey = 'MATT_BAN'; // Khóa chính của bảng // Khóa chính của bảng

    /**
     * Tạo thanh toán mới cho bàn
     * @param array $data Dữ liệu thanh toán
     * @return int|bool ID thanh toán mới hoặc false nếu thất bại
     */
    public function createPayment(array $data) {
        // Kiểm tra xem bảng có tồn tại không
        $checkSql = "SHOW TABLES LIKE '{$this->table}'";
        $result = $this->db->query($checkSql);
        if ($result->num_rows === 0) {
            error_log("Table {$this->table} does not exist!");
            // Tạo bảng nếu chưa tồn tại
            $this->createTableIfNotExists();
        }
        
        return $this->create($data);
    }

    /**
     * Tạo bảng thanhtoan nếu chưa tồn tại
     * Phương thức private để khởi tạo cấu trúc bảng thanh toán
     */
    private function createTableIfNotExists() {
        $sql = "CREATE TABLE IF NOT EXISTS `thanhtoan` (
            `MATT_BAN` int(11) NOT NULL AUTO_INCREMENT, -- Mã thanh toán bàn (khóa chính)
            `MABAN` int(11) NOT NULL, -- Mã bàn
            `ORDER_IDS` text DEFAULT NULL, -- Danh sách ID đơn hàng (JSON)
            `TOTAL_AMOUNT` decimal(10,2) NOT NULL DEFAULT 0.00, -- Tổng tiền
            `AMOUNT_PAID` decimal(10,2) NOT NULL DEFAULT 0.00, -- Số tiền khách trả
            `CHANGE_AMOUNT` decimal(10,2) NOT NULL DEFAULT 0.00, -- Tiền thừa trả lại
            `PAYMENT_METHOD` varchar(50) NOT NULL, -- Phương thức thanh toán
            `NOTE` text DEFAULT NULL, -- Ghi chú
            `STATUS` varchar(50) NOT NULL DEFAULT 'completed', -- Trạng thái thanh toán
            `NGAYTHANHTOAN` timestamp NOT NULL DEFAULT current_timestamp(), -- Ngày thanh toán
            PRIMARY KEY (`MATT_BAN`),
            KEY `MABAN` (`MABAN`),
            KEY `idx_ngaythanhtoan` (`NGAYTHANHTOAN`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->db->query($sql);
        error_log("Created table thanhtoan");
    }

    /**
     * Lấy danh sách thanh toán gần đây của một bàn
     * @param int $tableId Mã bàn
     * @return array Danh sách 5 thanh toán gần nhất
     */
    public function getRecentByTable(int $tableId) {
        $sql = "SELECT * FROM {$this->table} WHERE MABAN = ? ORDER BY NGAYTHANHTOAN DESC LIMIT 5";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $tableId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Lấy tất cả thanh toán kèm thông tin bàn
     * @return array Danh sách thanh toán với thông tin bàn đi kèm
     */
    public function getAllWithTableInfo() {
        $sql = "SELECT 
                    tt.*,
                    b.BANSO as table_number
                FROM {$this->table} tt
                LEFT JOIN ban b ON tt.MABAN = b.MABAN
                ORDER BY tt.NGAYTHANHTOAN DESC";
        
        $result = $this->db->query($sql);
        
        return $this->fetchAll($result);
    }

    /**
     * Lấy chi tiết thanh toán với tất cả thông tin liên quan
     * @param int $paymentId Mã thanh toán
     * @return array|null Thông tin thanh toán chi tiết hoặc null nếu không tìm thấy
     */
    public function getPaymentWithDetails(int $paymentId) {
        // Lấy thông tin thanh toán
        $sql = "SELECT 
                    tt.*,
                    b.BANSO as table_number
                FROM {$this->table} tt
                LEFT JOIN ban b ON tt.MABAN = b.MABAN
                WHERE tt.MATT_BAN = ?
                LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        
        $stmt->bind_param('i', $paymentId);
        $stmt->execute();
        $result = $stmt->get_result();
        $payment = $result->fetch_assoc();
        
        if (!$payment) {
            return null;
        }
        
        // Phân tích ORDER_IDS để lấy danh sách ID phiếu đặt hàng
        $orderIds = json_decode($payment['ORDER_IDS'], true);
        $orderFormIds = $orderIds['phieudathang'] ?? [];
        
        // Lấy thông tin phiếu đặt hàng và chi tiết món
        $payment['order_forms'] = [];
        if (!empty($orderFormIds)) {
            $placeholders = implode(',', array_fill(0, count($orderFormIds), '?'));
            $orderSql = "SELECT 
                            pdh.MAPHIEUDATHANG,
                            pdh.TONGTIEN,
                            pdh.TRANGTHAI,
                            pdh.NGAYDAT
                        FROM phieudathang pdh
                        WHERE pdh.MAPHIEUDATHANG IN ($placeholders)
                        ORDER BY pdh.NGAYDAT ASC";
            
            $orderStmt = $this->db->prepare($orderSql);
            $types = str_repeat('i', count($orderFormIds));
            $orderStmt->bind_param($types, ...$orderFormIds);
            $orderStmt->execute();
            $orderResult = $orderStmt->get_result();
            
            while ($order = $orderResult->fetch_assoc()) {
                $orderFormId = $order['MAPHIEUDATHANG'];
                
                // Lấy chi tiết món ăn của phiếu đặt hàng
                $itemsSql = "SELECT 
                                MAMON,
                                TENMON,
                                SOLUONG,
                                GIAMON,
                                GHICHUMON
                            FROM chitiet_pdh
                            WHERE MAPHIEUDATHANG = ?
                            ORDER BY MAMON ASC";
                
                $itemsStmt = $this->db->prepare($itemsSql);
                $itemsStmt->bind_param('i', $orderFormId);
                $itemsStmt->execute();
                $itemsResult = $itemsStmt->get_result();
                
                $items = [];
                while ($item = $itemsResult->fetch_assoc()) {
                    $items[] = $item;
                }
                
                $order['items'] = $items;
                $payment['order_forms'][] = $order;
            }
        }
        
        return $payment;
    }

    /**
     * Lấy thống kê thanh toán theo khoảng thời gian
     * @param string $fromDate Ngày bắt đầu (YYYY-MM-DD)
     * @param string $toDate Ngày kết thúc (YYYY-MM-DD)
     * @return array Thống kê thanh toán theo phương thức
     */
    public function getStatistics(string $fromDate, string $toDate) {
        $sql = "SELECT 
                    COUNT(*) as total_count, -- Tổng số lượng thanh toán
                    SUM(TOTAL_AMOUNT) as total_revenue, -- Tổng doanh thu
                    SUM(CASE WHEN PAYMENT_METHOD = 'Tiền mặt' THEN TOTAL_AMOUNT ELSE 0 END) as cash_revenue, -- Doanh thu tiền mặt
                    SUM(CASE WHEN PAYMENT_METHOD != 'Tiền mặt' THEN TOTAL_AMOUNT ELSE 0 END) as online_revenue, -- Doanh thu online
                    PAYMENT_METHOD, -- Phương thức thanh toán
                    COUNT(*) as method_count -- Số lượng theo phương thức
                FROM {$this->table}
                WHERE DATE(NGAYTHANHTOAN) BETWEEN ? AND ?
                GROUP BY PAYMENT_METHOD";
        
        $stmt = $this->db->prepare($sql);
        
        $stmt->bind_param('ss', $fromDate, $toDate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        return $this->fetchAll($result);
    }
}
