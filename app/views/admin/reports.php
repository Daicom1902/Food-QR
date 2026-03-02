<?php
/**
 * Reports View - Báo cáo doanh thu và thống kê món ăn bán chạy
 */
$title = 'Báo cáo - QR Ordering System';
$currentPage = 'reports';
$additionalCSS = [];
$additionalJS = ['/Quanly/public/js/report.js'];

ob_start();
?>

<!-- Reports Content -->
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-chart-bar"></i> Báo cáo</h1>
        <p class="text-muted">Thống kê doanh thu và món ăn bán chạy</p>
    </div>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3 align-items-end">
            <div class="col-md-2">
                <label for="reportType" class="form-label">Loại báo cáo</label>
                <select class="form-select" id="reportType" onchange="changeReportType()">
                    <option value="day">Theo ngày</option>
                    <option value="month">Theo tháng</option>
                    <option value="year">Theo năm</option>
                </select>
            </div>
            
            <!-- Filter theo ngày -->
            <div class="col-md-2 filter-day">
                <label for="reportStartDate" class="form-label">Từ ngày</label>
                <input type="date" class="form-control" id="reportStartDate">
            </div>
            <div class="col-md-2 filter-day">
                <label for="reportEndDate" class="form-label">Đến ngày</label>
                <input type="date" class="form-control" id="reportEndDate">
            </div>
            
            <!-- Filter theo tháng -->
            <div class="col-md-2 filter-month" style="display: none;">
                <label for="reportMonth" class="form-label">Tháng</label>
                <select class="form-select" id="reportMonth">
                    <option value="1">Tháng 1</option>
                    <option value="2">Tháng 2</option>
                    <option value="3">Tháng 3</option>
                    <option value="4">Tháng 4</option>
                    <option value="5">Tháng 5</option>
                    <option value="6">Tháng 6</option>
                    <option value="7">Tháng 7</option>
                    <option value="8">Tháng 8</option>
                    <option value="9">Tháng 9</option>
                    <option value="10">Tháng 10</option>
                    <option value="11">Tháng 11</option>
                    <option value="12">Tháng 12</option>
                </select>
            </div>
            <div class="col-md-2 filter-month" style="display: none;">
                <label for="reportMonthYear" class="form-label">Năm</label>
                <select class="form-select" id="reportMonthYear"></select>
            </div>
            
            <!-- Filter theo năm -->
            <div class="col-md-2 filter-year" style="display: none;">
                <label for="reportYear" class="form-label">Năm</label>
                <select class="form-select" id="reportYear"></select>
            </div>
            
            <div class="col-md-2">
                <label for="topLimit" class="form-label">Top món</label>
                <select class="form-select" id="topLimit">
                    <option value="5">Top 5</option>
                    <option value="10" selected>Top 10</option>
                    <option value="20">Top 20</option>
                </select>
            </div>

            <div class="col-md-2">
                <button class="btn btn-primary w-100" onclick="generateReport()">
                    <i class="fas fa-chart-line"></i> Tạo báo cáo
                </button>
            </div>
            <div class="col-md-2">
                <button class="btn btn-success w-100" onclick="exportAllReport()">
                    <i class="fas fa-file-excel"></i> Xuất Excel
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white h-100">
            <div class="card-body">
                <h6 class="card-title text-uppercase"><i class="fas fa-coins"></i> Tổng doanh thu</h6>
                <h3 id="totalRevenue">0 ₫</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white h-100">
            <div class="card-body">
                <h6 class="card-title text-uppercase"><i class="fas fa-receipt"></i> Số đơn hàng</h6>
                <h3 id="totalOrders">0</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white h-100">
            <div class="card-body">
                <h6 class="card-title text-uppercase"><i class="fas fa-calculator"></i> Trung bình/đơn</h6>
                <h3 id="avgOrderValue">0 ₫</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white h-100">
            <div class="card-body">
                <h6 class="card-title text-uppercase"><i class="fas fa-utensils"></i> Tổng món bán</h6>
                <h3 id="totalItemsSold">0</h3>
            </div>
        </div>
    </div>
</div>

<!-- Main Content: 2 Columns -->
<div class="row">
    <!-- Cột trái (6/12): Chi tiết doanh thu -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-table"></i> Chi tiết doanh thu</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                    <table class="table table-hover table-striped table-sm" id="revenueTable">
                        <thead class="table-dark sticky-top">
                            <tr>
                                <th>Thời gian</th>
                                <th class="text-center">Số đơn</th>
                                <th class="text-end">Doanh thu</th>
                            </tr>
                        </thead>
                        <tbody id="revenueTableBody">
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">
                                    <i class="fas fa-info-circle"></i> Nhấn "Tạo báo cáo"
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="table-light fw-bold" id="revenueTableFoot" style="display: none;">
                            <tr>
                                <td>Tổng cộng</td>
                                <td class="text-center" id="footTotalOrders">0</td>
                                <td class="text-end" id="footTotalRevenue">0 ₫</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Cột phải (6/12): Món bán chạy -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-fire"></i> Món ăn bán chạy</h5>
                <div>
                    <span class="badge bg-light text-dark" id="topSellingBadge" style="display: none;">
                        <i class="fas fa-trophy text-warning"></i> <span id="topSellingItem">-</span>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                    <table class="table table-hover table-striped table-sm" id="bestsellerTable">
                        <thead class="table-dark sticky-top">
                            <tr>
                                <th class="text-center" style="width: 50px;">Hạng</th>
                                <th>Tên món</th>
                                <th class="text-center">SL bán</th>
                                <th class="text-end">Doanh thu</th>
                            </tr>
                        </thead>
                        <tbody id="bestsellerTableBody">
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    <i class="fas fa-info-circle"></i> Nhấn "Tạo báo cáo"
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- SheetJS for Excel export -->
<script src="https://cdn.sheetjs.com/xlsx-0.20.0/package/dist/xlsx.full.min.js"></script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin.php';
?>
