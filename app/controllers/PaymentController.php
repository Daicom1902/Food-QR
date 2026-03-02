<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\TablePayment;

/**
 * Controller xử lý thanh toán
 * Quản lý các yêu cầu API liên quan đến thanh toán và báo cáo doanh thu
 */
class PaymentController extends BaseController
{
    private TablePayment $paymentModel;

    /**
     * Khởi tạo controller
     * Tạo instance của TablePayment model
     */
    public function __construct()
    {
        $this->paymentModel = new TablePayment();
    }

    /**
     * Lấy danh sách tất cả thanh toán (đã thanh toán và chưa thanh toán)
     * GET /api/payments?status=paid|unpaid|all
     * @return void Trả về JSON danh sách thanh toán
     */
    public function index(): void
    {
        try {
            $status = $_GET['status'] ?? 'all'; // Lọc theo trạng thái: paid/unpaid/all
            $db = \App\Core\Database::getInstance()->getConnection();
            $results = [];
            
            // Lấy các đơn hàng đã thanh toán từ bảng thanhtoan
            if ($status === 'paid' || $status === 'all') {
                $sqlPaid = "SELECT 
                            tt.MATT_BAN as id,
                            tt.MATT_BAN as MATT_BAN,
                            tt.MABAN as table_id,
                            b.BANSO as table_number,
                            tt.TOTAL_AMOUNT,
                            tt.AMOUNT_PAID,
                            tt.CHANGE_AMOUNT,
                            tt.PAYMENT_METHOD,
                            tt.NOTE,
                            tt.STATUS,
                            tt.NGAYTHANHTOAN,
                            tt.ORDER_IDS,
                            'paid' as payment_status
                        FROM thanhtoan tt
                        LEFT JOIN ban b ON tt.MABAN = b.MABAN
                        WHERE DATE(tt.NGAYTHANHTOAN) = CURDATE()
                        ORDER BY tt.NGAYTHANHTOAN DESC";
                
                $result = $db->query($sqlPaid);
                while ($row = $result->fetch_assoc()) {
                    // Chứa dữ liệu thanh toán đã hoàn thành vào mảng kết quả
                    $results[] = [
                        'id' => $row['id'],
                        'MATT_BAN' => $row['MATT_BAN'],
                        'table_id' => $row['table_id'],
                        'table_number' => $row['table_number'] ?? 'N/A',
                        'TOTAL_AMOUNT' => (float)$row['TOTAL_AMOUNT'],
                        'AMOUNT_PAID' => (float)($row['AMOUNT_PAID'] ?? $row['TOTAL_AMOUNT']),
                        'CHANGE_AMOUNT' => (float)($row['CHANGE_AMOUNT'] ?? 0),
                        'PAYMENT_METHOD' => $row['PAYMENT_METHOD'],
                        'NOTE' => $row['NOTE'],
                        'STATUS' => 'completed',
                        'NGAYTHANHTOAN' => $row['NGAYTHANHTOAN'],
                        'ORDER_IDS' => $row['ORDER_IDS'],
                        'payment_status' => 'paid',
                        'order_count' => null
                    ];
                }
            }
            
            // Lấy các đơn hàng chưa thanh toán theo bàn
            if ($status === 'unpaid' || $status === 'all') {
                $sqlUnpaid = "SELECT 
                            b.MABAN as table_id,
                            b.BANSO as table_number,
                            COUNT(pdh.MAPHIEUDATHANG) as order_count,
                            COALESCE(SUM(pdh.TONGTIEN), 0) as total_amount,
                            MAX(pdh.NGAYCAPNHAT) as last_updated,
                            GROUP_CONCAT(pdh.MAPHIEUDATHANG) as order_form_ids
                        FROM ban b
                        JOIN phieudathang pdh ON b.MABAN = pdh.MABAN
                        WHERE IFNULL(pdh.TRANGTHAI, '') != 'Đã thanh toán'
                        GROUP BY b.MABAN
                        ORDER BY b.BANSO ASC";
                
                $result = $db->query($sqlUnpaid);
                while ($row = $result->fetch_assoc()) {
                    // Chứa dữ liệu thanh toán chưa hoàn thành vào mảng kết quả
                    $results[] = [
                        'id' => 'unpaid_' . $row['table_id'],
                        'MATT_BAN' => null,
                        'table_id' => $row['table_id'],
                        'table_number' => $row['table_number'],
                        'TOTAL_AMOUNT' => (float)$row['total_amount'],
                        'AMOUNT_PAID' => null,
                        'CHANGE_AMOUNT' => null,
                        'PAYMENT_METHOD' => 'Chưa thanh toán',
                        'NOTE' => null,
                        'STATUS' => 'pending',
                        'NGAYTHANHTOAN' => $row['last_updated'],
                        'ORDER_IDS' => $row['order_form_ids'],
                        'payment_status' => 'unpaid',
                        'order_count' => (int)$row['order_count']
                    ];
                }
            }
            
            $this->json([
                'status' => 'success',
                'data' => $results
            ]);
        } catch (\Throwable $e) {
            error_log('PaymentController index error: ' . $e->getMessage());
            $this->error('Không thể tải danh sách thanh toán', 500);
        }
    }

    /**
     * Lấy chi tiết thanh toán theo ID
     * GET /api/payments/{id}
     * @return void Trả về JSON chi tiết thanh toán
     */
    public function show(): void
    {
        $id = (int)($this->getParam('id') ?? 0);
        
        // Kiểm tra ID có hợp lệ không
        if ($id <= 0) {
            $this->error('ID không hợp lệ', 422);
            return;
        }

        try {
            // Lấy thông tin thanh toán chi tiết từ model
            $payment = $this->paymentModel->getPaymentWithDetails($id);
            
            if (!$payment) {
                $this->error('Không tìm thấy thanh toán', 404);
                return;
            }

            $this->json([
                'status' => 'success',
                'data' => $payment
            ]);
        } catch (\Throwable $e) {
            error_log('PaymentController show error: ' . $e->getMessage());
            $this->error('Không thể tải thông tin thanh toán', 500);
        }
    }

    /**
     * Lấy thống kê thanh toán
     * GET /api/payments/statistics
     * @return void Trả về JSON thống kê thanh toán theo khoảng thời gian
     */
    public function statistics(): void
    {
        try {
            // Mặc định lấy thống kê từ đầu tháng đến nay
            $fromDate = $_GET['from_date'] ?? date('Y-m-01');
            $toDate = $_GET['to_date'] ?? date('Y-m-d');
            
            // Lấy thống kê từ model
            $stats = $this->paymentModel->getStatistics($fromDate, $toDate);
            
            $this->json([
                'status' => 'success',
                'data' => $stats
            ]);
        } catch (\Throwable $e) {
            error_log('PaymentController statistics error: ' . $e->getMessage());
            $this->error('Không thể tải thống kê', 500);
        }
    }

    /**
     * Lấy báo cáo doanh thu theo khoảng thời gian
     * GET /api/payments/report?start_date=YYYY-MM-DD&end_date=YYYY-MM-DD&type=day|month|year
     * @return void Trả về JSON báo cáo doanh thu theo ngày/tháng/năm
     */
    public function report(): void
    {
        try {
            // Lấy tham số tìm kiếm
            $startDate = $_GET['start_date'] ?? date('Y-m-01');
            $endDate = $_GET['end_date'] ?? date('Y-m-d');
            $type = $_GET['type'] ?? 'day'; // Loại báo cáo: day/month/year
            
            $db = \App\Core\Database::getInstance()->getConnection();
            
            // Xây dựng câu lệnh GROUP BY dựa trên loại báo cáo
            $groupBy = 'DATE(tt.NGAYTHANHTOAN)';
            $selectDate = 'DATE(tt.NGAYTHANHTOAN) as date_label';
            
            if ($type === 'month') {
                // Nhóm theo ngày trong tháng
                $groupBy = 'DAY(tt.NGAYTHANHTOAN)';
                $selectDate = 'DAY(tt.NGAYTHANHTOAN) as day_num, DATE(tt.NGAYTHANHTOAN) as date_label';
            } elseif ($type === 'year') {
                // Nhóm theo tháng trong năm
                $groupBy = 'MONTH(tt.NGAYTHANHTOAN)';
                $selectDate = 'MONTH(tt.NGAYTHANHTOAN) as month_num, MONTHNAME(tt.NGAYTHANHTOAN) as date_label';
            }
            
            $sql = "SELECT 
                        {$selectDate},
                        COUNT(tt.MATT_BAN) as order_count,
                        SUM(tt.TOTAL_AMOUNT) as total_revenue
                    FROM thanhtoan tt
                    WHERE DATE(tt.NGAYTHANHTOAN) BETWEEN ? AND ?
                    GROUP BY {$groupBy}
                    ORDER BY tt.NGAYTHANHTOAN ASC";
            
            $stmt = $db->prepare($sql);
            $stmt->bind_param('ss', $startDate, $endDate);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            $totalRevenue = 0;
            $totalOrders = 0;
            $totalItems = 0;
            
            // Xử lý kết quả và tính tổng
            while ($row = $result->fetch_assoc()) {
                $revenue = (float)$row['total_revenue'];
                $orders = (int)$row['order_count'];
                
                $data[] = [
                    'label' => $type === 'year' ? 'Tháng ' . $row['month_num'] : $row['date_label'],
                    'orders' => $orders,
                    'revenue' => $revenue
                ];
                
                $totalRevenue += $revenue;
                $totalOrders += $orders;
            }
            
            // Lấy tổng số món đã bán
            $itemsSql = "SELECT SUM(ct.SOLUONG) as total_items
                        FROM chitiet_pdh ct
                        JOIN phieudathang pdh ON ct.MAPHIEUDATHANG = pdh.MAPHIEUDATHANG
                        WHERE pdh.TRANGTHAI = 'Hoàn thành'
                        AND DATE(pdh.NGAYCAPNHAT) BETWEEN ? AND ?";
            $itemsStmt = $db->prepare($itemsSql);
            $itemsStmt->bind_param('ss', $startDate, $endDate);
            $itemsStmt->execute();
            $itemsResult = $itemsStmt->get_result();
            $itemsRow = $itemsResult->fetch_assoc();
            $totalItems = (int)($itemsRow['total_items'] ?? 0);
            
            // Trả về dữ liệu báo cáo kèm tổng kết
            $this->json([
                'status' => 'success',
                'data' => $data,
                'summary' => [
                    'total_revenue' => $totalRevenue, // Tổng doanh thu
                    'total_orders' => $totalOrders, // Tổng số đơn
                    'total_items' => $totalItems, // Tổng số món bán
                    'avg_order_value' => $totalOrders > 0 ? round($totalRevenue / $totalOrders, 0) : 0 // Giá trị đơn trung bình
                ]
            ]);
        } catch (\Throwable $e) {
            error_log('PaymentController report error: ' . $e->getMessage());
            $this->error('Không thể tải báo cáo doanh thu: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Lấy danh sách món bán chạy nhất
     * GET /api/payments/bestsellers?start_date=YYYY-MM-DD&end_date=YYYY-MM-DD&limit=10
     * @return void Trả về JSON danh sách món bán chạy theo số lượng và doanh thu
     */
    public function bestsellers(): void
    {
        try {
            // Lấy tham số tìm kiếm
            $startDate = $_GET['start_date'] ?? null;
            $endDate = $_GET['end_date'] ?? null;
            $limit = (int)($_GET['limit'] ?? 10); // Giới hạn số món hiển thị
            
            $db = \App\Core\Database::getInstance()->getConnection();
            
            // Xây dựng điều kiện WHERE
            $whereClause = "WHERE pdh.TRANGTHAI = 'Hoàn thành'";
            $params = [];
            $types = '';
            
            // Nếu có khoảng thời gian, thêm vào điều kiện lọc
            if ($startDate && $endDate) {
                $whereClause .= " AND DATE(pdh.NGAYCAPNHAT) BETWEEN ? AND ?";
                $params[] = $startDate;
                $params[] = $endDate;
                $types = 'ss';
            }
            
            $sql = "SELECT 
                        ct.MAMON as menu_id,
                        ct.TENMON as name,
                        COALESCE(dm.TENDM, 'Chưa phân loại') as category_name,
                        ct.GIAMON as price,
                        SUM(ct.SOLUONG) as total_quantity,
                        SUM(ct.SOLUONG * ct.GIAMON) as total_revenue
                    FROM chitiet_pdh ct
                    JOIN phieudathang pdh ON ct.MAPHIEUDATHANG = pdh.MAPHIEUDATHANG
                    LEFT JOIN menu m ON ct.MAMON = m.MAMON
                    LEFT JOIN danhmuc dm ON m.MADM = dm.MADM
                    {$whereClause}
                    GROUP BY ct.MAMON, ct.TENMON, ct.GIAMON, dm.TENDM
                    ORDER BY total_quantity DESC
                    LIMIT ?";
            
            $stmt = $db->prepare($sql);
            
            if (!empty($params)) {
                $params[] = $limit;
                $types .= 'i';
                $stmt->bind_param($types, ...$params);
            } else {
                $stmt->bind_param('i', $limit);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            $data = [];
            $totalQuantity = 0;
            $topByQty = null; // Món bán chạy nhất theo số lượng
            $topByRevenue = null; // Món bán chạy nhất theo doanh thu
            $maxRevenue = 0;
            
            // Xử lý kết quả và tính toán thống kê
            while ($row = $result->fetch_assoc()) {
                $item = [
                    'id' => $row['menu_id'],
                    'name' => $row['name'],
                    'category' => $row['category_name'],
                    'price' => (float)$row['price'],
                    'quantity' => (int)$row['total_quantity'],
                    'revenue' => (float)$row['total_revenue']
                ];
                
                $data[] = $item;
                $totalQuantity += $item['quantity'];
                
                // Món đầu tiên là món bán chạy nhất theo số lượng (vì đã ORDER BY total_quantity DESC)
                if (!$topByQty) {
                    $topByQty = $item;
                }
                
                // Tìm món có doanh thu cao nhất
                if ($item['revenue'] > $maxRevenue) {
                    $maxRevenue = $item['revenue'];
                    $topByRevenue = $item;
                }
            }
            
            // Trả về danh sách món bán chạy kèm tổng kết
            $this->json([
                'status' => 'success',
                'data' => $data,
                'summary' => [
                    'total_items_sold' => $totalQuantity, // Tổng số món đã bán
                    'top_by_quantity' => $topByQty, // Món bán chạy nhất theo số lượng
                    'top_by_revenue' => $topByRevenue // Món bán chạy nhất theo doanh thu
                ]
            ]);
        } catch (\Throwable $e) {
            error_log('PaymentController bestsellers error: ' . $e->getMessage());
            $this->error('Không thể tải thống kê món bán chạy: ' . $e->getMessage(), 500);
        }
    }
}
