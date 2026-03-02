<?php
/**
 * Settings View
 */
$title = 'Cài đặt - QR Ordering System';
$currentPage = 'settings';
$additionalCSS = [];
$additionalJS = ['/Quanly/public/js/setting.js'];

ob_start();
?>

<!-- Settings Content -->
<div class="row mb-4">
    <div class="col">
        <h1><i class="fas fa-cog"></i> Cài đặt hệ thống</h1>
        <p class="text-muted">Cấu hình thông tin nhà hàng và hệ thống</p>
    </div>
</div>

<!-- Settings Form -->
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-store"></i> Thông tin nhà hàng</h5>
            </div>
            <div class="card-body">
                <form id="settingsForm">
                    <div class="mb-3">
                        <label for="restaurantName" class="form-label">Tên nhà hàng <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="restaurantName" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Địa chỉ</label>
                        <textarea class="form-control" id="address" rows="2"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="phone" class="form-label">Số điện thoại</label>
                                <input type="tel" class="form-control" id="phone">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="taxRate" class="form-label">Thuế VAT (%) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="taxRate" min="0" max="100" step="0.01" required>
                                <small class="text-muted">0 - 100%</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="serviceFee" class="form-label">Phí phục vụ (%) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="serviceFee" min="0" max="100" step="0.01" required>
                                <small class="text-muted">0 - 100%</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="currency" class="form-label">Đơn vị tiền tệ</label>
                        <select class="form-select" id="currency">
                            <option value="VND">VND - Việt Nam Đồng</option>
                            <option value="USD">USD - US Dollar</option>
                            <option value="EUR">EUR - Euro</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="timezone" class="form-label">Múi giờ</label>
                        <select class="form-select" id="timezone">
                            <option value="Asia/Ho_Chi_Minh">UTC+7 - Hồ Chí Minh</option>
                            <option value="Asia/Bangkok">UTC+7 - Bangkok</option>
                            <option value="Asia/Singapore">UTC+8 - Singapore</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="openingHours" class="form-label">Giờ mở cửa</label>
                        <input type="text" class="form-control" id="openingHours" placeholder="08:00 - 22:00">
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Mô tả</label>
                        <textarea class="form-control" id="description" rows="3"></textarea>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-primary" onclick="saveSettings()">
                            <i class="fas fa-save"></i> Lưu cài đặt
                        </button>
                        <button type="button" class="btn btn-warning" onclick="resetSettings()">
                            <i class="fas fa-undo"></i> Khôi phục mặc định
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Quick Stats -->
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Thông tin hệ thống</h5>
            </div>
            <div class="card-body">
                <p><strong>Phiên bản:</strong> 1.0.0</p>
                <p><strong>Ngày cài đặt:</strong> <?= date('d/m/Y') ?></p>
                <p><strong>Database:</strong> MySQL</p>
                <p><strong>Server:</strong> Apache/PHP</p>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-tools"></i> Công cụ</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <button class="btn btn-outline-primary" onclick="clearCache()">
                        <i class="fas fa-broom"></i> Xóa cache
                    </button>
                    <button class="btn btn-outline-success" onclick="backupDatabase()">
                        <i class="fas fa-database"></i> Sao lưu dữ liệu
                    </button>
                    <button class="btn btn-outline-info" onclick="viewLogs()">
                        <i class="fas fa-file-alt"></i> Xem logs
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../layouts/admin.php';
?>
