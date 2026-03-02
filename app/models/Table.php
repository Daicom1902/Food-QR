<?php

namespace App\Models;

use App\Core\BaseModel;

/**
 * Table Model
 * Quản lý dữ liệu bàn
 */
class Table extends BaseModel {
    protected $table = 'ban';
    protected $primaryKey = 'MABAN';

    /**
     * Lấy tất cả bàn
     */
    public function getAllTables() {
        $sql = "SELECT * FROM {$this->table} ORDER BY BANSO";
        $result = $this->db->query($sql);
        return $this->fetchAll($result);
    }

    /**
     * Lấy bàn theo trạng thái
     */
    public function getByStatus($status) {
        $sql = "SELECT * FROM {$this->table} WHERE TRANGTHAI = ? ORDER BY BANSO";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $status);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Tạo bàn mới
     */
    public function createTable($data) {
        $sql = "INSERT INTO {$this->table} (BANSO, QRCODE, TRANGTHAI, SUCCHUA, NGAYTAO, NGAYCAPNHAT) 
                VALUES (?, ?, ?, ?, NOW(), NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param(
            'sssi',
            $data['BANSO'],
            $data['QRCODE'],
            $data['TRANGTHAI'],
            $data['SUCCHUA']
        );
        
        if ($stmt->execute()) {
            return $this->db->getLastInsertId();
        }
        
        return false;
    }

    /**
     * Cập nhật bàn
     */
    public function updateTable($id, $data) {
        $sql = "UPDATE {$this->table} 
                SET BANSO = ?, TRANGTHAI = ?, SUCCHUA = ?, NGAYCAPNHAT = NOW() 
                WHERE MABAN = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param(
            'ssii',
            $data['BANSO'],
            $data['TRANGTHAI'],
            $data['SUCCHUA'],
            $id
        );
        
        return $stmt->execute();
    }

    /**
     * Cập nhật trạng thái bàn
     */
    public function updateStatus($id, $status) {
        $sql = "UPDATE {$this->table} 
                SET TRANGTHAI = ?, NGAYCAPNHAT = NOW() 
                WHERE MABAN = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('si', $status, $id);
        return $stmt->execute();
    }

    /**
     * Xóa bàn
     */
    public function deleteTable($id) {
        return $this->delete($id);
    }

    /**
     * Kiểm tra số bàn đã tồn tại chưa
     */
    public function isTableNumberExists($tableNumber, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE BANSO = ?";
        
        if ($excludeId) {
            $sql .= " AND MABAN != ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('si', $tableNumber, $excludeId);
        } else {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('s', $tableNumber);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        return $row['count'] > 0;
    }

    /**
     * Đếm số bàn theo trạng thái
     */
    public function countByStatus($status) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE TRANGTHAI = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $status);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['count'];
    }

    /**
     * Lấy tất cả bàn trống
     */
    public function getFreeTables() {
        return $this->getByStatus('free');
    }

    /**
     * Lấy thống kê bàn
     */
    public function getStatistics() {
        $sql = "SELECT 
                COUNT(*) as total_tables,
                SUM(CASE WHEN TRANGTHAI = 'free' THEN 1 ELSE 0 END) as free_tables,
                SUM(CASE WHEN TRANGTHAI = 'occupied' THEN 1 ELSE 0 END) as occupied_tables,
                SUM(CASE WHEN TRANGTHAI = 'reserved' THEN 1 ELSE 0 END) as reserved_tables,
                SUM(SUCCHUA) as total_capacity
                FROM {$this->table}";
        
        $result = $this->db->query($sql);
        return $result->fetch_assoc();
    }

    /**
     * Chuyển đổi trạng thái bàn
     */
    public function toggleStatus($id, $newStatus) {
        return $this->updateStatus($id, $newStatus);
    }

    /**
     * Lấy bàn theo số bàn
     */
    public function findByTableNumber($tableNumber) {
        $sql = "SELECT * FROM {$this->table} WHERE BANSO = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $tableNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    /**
     * Lấy lịch sử sử dụng bàn
     */
    public function getTableHistory($tableId, $limit = 10) {
        $sql = "SELECT d.*, COUNT(ct.MAMON) as item_count 
                FROM donhang d 
                LEFT JOIN chitietdonhang ct ON d.MADONHANG = ct.MADONHANG 
                WHERE d.MABAN = ? 
                GROUP BY d.MADONHANG 
                ORDER BY d.NGAYTAO DESC 
                LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ii', $tableId, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    /**
     * Cập nhật QR code
     */
    public function updateQRCode($id, $qrCode) {
        $sql = "UPDATE {$this->table} SET QRCODE = ?, NGAYCAPNHAT = NOW() WHERE MABAN = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('si', $qrCode, $id);
        return $stmt->execute();
    }

    /**
     * Cập nhật sức chứa
     */
    public function updateCapacity($id, $capacity) {
        $sql = "UPDATE {$this->table} SET SUCCHUA = ?, NGAYCAPNHAT = NOW() WHERE MABAN = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ii', $capacity, $id);
        return $stmt->execute();
    }

    /**
     * Kiểm tra bàn có đơn hàng "đang xử lý" hay không
     */
    public function hasProcessingOrders(int $tableId): bool {
        $sql = "SELECT COUNT(*) as count FROM donhang WHERE MABAN = ? AND IFNULL(TRANGTHAI, '') != 'Đã thanh toán'";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $tableId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        if (((int)($row['count'] ?? 0)) > 0) {
            return true;
        }

        // Kiểm tra phiếu đặt hàng thuộc đơn hàng chưa thanh toán
        $formSql = "SELECT COUNT(*) as count FROM phieudathang pdh 
                    JOIN donhang dh ON pdh.MADONHANG = dh.MADONHANG 
                    WHERE pdh.MABAN = ? AND dh.TRANGTHAI = 'Chờ thanh toán'";
        $formStmt = $this->db->prepare($formSql);
        $formStmt->bind_param('i', $tableId);
        $formStmt->execute();
        $formResult = $formStmt->get_result();
        $formRow = $formResult->fetch_assoc();
        return ((int)($formRow['count'] ?? 0)) > 0;
    }

    public function getUnpaidOrdersByTable(int $tableId): array {
        $sql = "SELECT MADONHANG, MABAN, TONGTIEN, TRANGTHAI, NGAYTAO, NGAYCAPNHAT FROM donhang WHERE MABAN = ? AND TRANGTHAI = 'Chờ thanh toán' ORDER BY NGAYTAO ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $tableId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    public function getUnpaidOrderFormsByTable(int $tableId): array {
        // Chỉ lấy phiếu thuộc đơn hàng chưa thanh toán
        $sql = "SELECT pdh.MAPHIEUDATHANG, pdh.MADONHANG, pdh.MABAN, pdh.TONGTIEN, pdh.TRANGTHAI, pdh.NGAYDAT as NGAYTAO, pdh.NGAYCAPNHAT 
                FROM phieudathang pdh
                JOIN donhang dh ON pdh.MADONHANG = dh.MADONHANG
                WHERE pdh.MABAN = ? AND dh.TRANGTHAI = 'Chờ thanh toán' 
                ORDER BY pdh.NGAYDAT ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $tableId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $this->fetchAll($result);
    }

    public function getOrderSummaries(): array {
        // Lấy danh sách các bàn có đơn hàng, kiểm tra trạng thái thanh toán từ donhang
        // Hiển thị cả đơn đã thanh toán và chưa thanh toán
        $sql = "SELECT b.MABAN, b.BANSO, b.TRANGTHAI as table_status, 
                       COUNT(pdh.MAPHIEUDATHANG) as order_count, 
                       COALESCE(SUM(pdh.TONGTIEN), 0) as total_amount, 
                       MAX(pdh.NGAYCAPNHAT) as last_updated,
                       dh.MADONHANG,
                       dh.TRANGTHAI as payment_status
                FROM ban b
                JOIN donhang dh ON b.MABAN = dh.MABAN
                JOIN phieudathang pdh ON dh.MADONHANG = pdh.MADONHANG
                WHERE pdh.TRANGTHAI IN ('Chờ xác nhận', 'Đang xử lý', 'Hoàn thành')
                GROUP BY b.MABAN, dh.MADONHANG, dh.TRANGTHAI
                ORDER BY dh.TRANGTHAI ASC, b.BANSO ASC, dh.NGAYTAO DESC";
        $result = $this->db->query($sql);
        return $this->fetchAll($result);
    }

    public function markOrdersAsPaid(array $orderIds): bool {
        if (empty($orderIds)) {
            return true;
        }

        $placeholders = implode(', ', array_fill(0, count($orderIds), '?'));
        $sql = "UPDATE donhang SET TRANGTHAI = 'Đã thanh toán', NGAYCAPNHAT = NOW() WHERE MADONHANG IN ({$placeholders})";
        $stmt = $this->db->prepare($sql);
        $types = str_repeat('i', count($orderIds));
        $stmt->bind_param($types, ...$orderIds);
        return $stmt->execute();
    }

    public function markOrderFormsAsPaid(array $orderFormIds): bool {
        if (empty($orderFormIds)) {
            error_log("markOrderFormsAsPaid: No order form IDs provided");
            return true;
        }

        error_log("markOrderFormsAsPaid: Marking orders as paid for phieudathang: " . json_encode($orderFormIds));
        $placeholders = implode(', ', array_fill(0, count($orderFormIds), '?'));
        $types = str_repeat('i', count($orderFormIds));
        
        // Chỉ cập nhật donhang thành "Đã thanh toán" (phieudathang giữ nguyên trạng thái xử lý)
        $sqlDonhang = "UPDATE donhang SET TRANGTHAI = 'Đã thanh toán', NGAYCAPNHAT = NOW() 
                       WHERE MADONHANG IN (SELECT DISTINCT MADONHANG FROM phieudathang WHERE MAPHIEUDATHANG IN ({$placeholders}))";
        $stmtDonhang = $this->db->prepare($sqlDonhang);
        if (!$stmtDonhang) {
            error_log("markOrderFormsAsPaid: Prepare failed - " . $this->db->error);
            return false;
        }
        $stmtDonhang->bind_param($types, ...$orderFormIds);
        $result = $stmtDonhang->execute();
        $affectedRows = $stmtDonhang->affected_rows;
        error_log("markOrderFormsAsPaid: Update donhang result: " . ($result ? 'success' : 'failed') . ", affected rows: $affectedRows");
        
        if (!$result) {
            error_log("markOrderFormsAsPaid: Error - " . $stmtDonhang->error);
        }
        
        return $result;
    }

    /**
     * Delete paid orders from table (optional - for complete reset)
     * Only use this if you want to completely remove order history
     */
    public function deletePaidOrdersFromTable(int $tableId): bool {
        // Xóa phieudathang liên quan đến donhang đã thanh toán
        $sql1 = "DELETE FROM phieudathang WHERE MADONHANG IN (SELECT MADONHANG FROM donhang WHERE MABAN = ? AND TRANGTHAI = 'Đã thanh toán')";
        $stmt1 = $this->db->prepare($sql1);
        $stmt1->bind_param('i', $tableId);
        $stmt1->execute();

        // Xóa donhang đã thanh toán
        $sql2 = "DELETE FROM donhang WHERE MABAN = ? AND TRANGTHAI = 'Đã thanh toán'";
        $stmt2 = $this->db->prepare($sql2);
        $stmt2->bind_param('i', $tableId);
        return $stmt2->execute();
    }

    /**
     * Reset table to initial state after payment
     */
    public function resetTableAfterPayment(int $tableId): bool {
        // Update table status to 'trống'
        $sql = "UPDATE {$this->table} SET TRANGTHAI = 'trống', NGAYCAPNHAT = NOW() WHERE MABAN = ?";
        error_log("RESET TABLE: Executing SQL: $sql with tableId: $tableId");
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $tableId);
        $result = $stmt->execute();
        
        $affectedRows = $stmt->affected_rows;
        error_log("RESET TABLE: Result: " . ($result ? 'SUCCESS' : 'FAILED') . ", Affected rows: $affectedRows");
        
        if (!$result) {
            error_log("RESET TABLE ERROR: " . $stmt->error);
            return false;
        }
        
        // If affected rows is 0, table might already be in 'trống' state or not exist
        // But we still return true if execute succeeded without error
        if ($affectedRows === 0) {
            error_log("RESET TABLE WARNING: No rows affected - table might already be 'trống' or not exist");
        }
        
        return true;
    }

    public function markOrderFormsByOrderIdAsPaid(array $orderIds): bool {
        if (empty($orderIds)) {
            return true;
        }

        $placeholders = implode(', ', array_fill(0, count($orderIds), '?'));
        $sql = "UPDATE phieudathang SET TRANGTHAI = 'Hoàn thành', NGAYCAPNHAT = NOW() WHERE MADONHANG IN ({$placeholders})";
        $stmt = $this->db->prepare($sql);
        $types = str_repeat('i', count($orderIds));
        $stmt->bind_param($types, ...$orderIds);
        return $stmt->execute();
    }

    /**
     * Lấy số bàn tiếp theo (tự động tăng - lấp khoảng trống)
     */
    public function getNextTableNumber(): string {
        // Lấy tất cả số bàn hiện có và sắp xếp theo thứ tự tăng dần
        $sql = "SELECT 
                    CASE 
                        WHEN BANSO REGEXP '^Bàn [0-9]+$' THEN CAST(SUBSTRING(BANSO, 5) AS UNSIGNED)
                        WHEN BANSO REGEXP '^[0-9]+$' THEN CAST(BANSO AS UNSIGNED)
                        ELSE 0
                    END as num_banso 
                FROM {$this->table} 
                WHERE BANSO REGEXP '^(Bàn [0-9]+|[0-9]+)$'
                AND (
                    CASE 
                        WHEN BANSO REGEXP '^Bàn [0-9]+$' THEN CAST(SUBSTRING(BANSO, 5) AS UNSIGNED)
                        WHEN BANSO REGEXP '^[0-9]+$' THEN CAST(BANSO AS UNSIGNED)
                        ELSE 0
                    END
                ) > 0
                ORDER BY num_banso ASC";
        
        $result = $this->db->query($sql);
        $existingNumbers = [];
        
        while ($row = $result->fetch_assoc()) {
            $existingNumbers[] = (int)$row['num_banso'];
        }
        
        // Nếu không có bàn nào, bắt đầu từ 1
        if (empty($existingNumbers)) {
            return '1';
        }
        
        // Tìm số nhỏ nhất còn trống
        for ($i = 1; $i <= max($existingNumbers) + 1; $i++) {
            if (!in_array($i, $existingNumbers)) {
                return (string)$i;
            }
        }
        
        // Fallback: nếu không tìm thấy khoảng trống, trả về số lớn nhất + 1
        return (string)(max($existingNumbers) + 1);
    }

    /**
     * Method for testing - get database connection
     */
    public function getDbConnection() {
        return $this->db;
    }

    /**
     * Tìm ID trống tiếp theo (để ID khớp với số bàn)
     */
    public function getNextAvailableId(): int {
        // Lấy tất cả ID hiện có và sắp xếp
        $sql = "SELECT MABAN FROM {$this->table} ORDER BY MABAN ASC";
        $result = $this->db->query($sql);
        $existingIds = [];
        
        while ($row = $result->fetch_assoc()) {
            $existingIds[] = (int)$row['MABAN'];
        }
        
        // Nếu không có ID nào, bắt đầu từ 1
        if (empty($existingIds)) {
            return 1;
        }
        
        // Tìm ID nhỏ nhất còn trống
        for ($i = 1; $i <= max($existingIds) + 1; $i++) {
            if (!in_array($i, $existingIds)) {
                return $i;
            }
        }
        
        // Fallback
        return max($existingIds) + 1;
    }

    /**
     * Tạo bàn mới với ID cụ thể
     */
    public function createTableWithId($id, $data) {
        $sql = "INSERT INTO {$this->table} (MABAN, BANSO, QRCODE, TRANGTHAI, SUCCHUA, NGAYTAO, NGAYCAPNHAT) 
                VALUES (?, ?, ?, ?, ?, NOW(), NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param(
            'isssi',
            $id,
            $data['BANSO'],
            $data['QRCODE'],
            $data['TRANGTHAI'],
            $data['SUCCHUA']
        );
        
        if ($stmt->execute()) {
            return $id;
        }
        
        return false;
    }
}
