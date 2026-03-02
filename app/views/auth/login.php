<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - QR Ordering System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/Quanly/public/css/login.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card-container {
            max-width: 450px;
            width: 100%;
            padding: 20px;
        }
        .card {
            border-radius: 15px;
        }
        .form-toggle {
            color: #667eea;
            cursor: pointer;
            text-decoration: underline;
        }
        .form-toggle:hover {
            color: #764ba2;
        }
        form:invalid {
            box-shadow: none !important;
        }
        input:invalid {
            box-shadow: none !important;
            border-color: #ced4da !important;
        }
        input:focus {
            border-color: #86b7fe !important;
        }
    </style>
</head>
<body>
    <div class="container card-container">
        <div class="card shadow-lg">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <i class="fas fa-utensils fa-3x text-primary mb-3"></i>
                    <h2>QR Ordering System</h2>
                </div>

                <!-- Login Form -->
                <div id="loginForm">
                    <h4 class="text-center mb-4">Đăng nhập</h4>
                    <form id="loginFormElement" onsubmit="handleLogin(event)">
                        <div class="mb-3">
                            <label for="tendangnhap" class="form-label">Tên đăng nhập</label>
                            <input type="text" class="form-control" id="tendangnhap" name="tendangnhap" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Mật khẩu</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div id="loginError" class="alert alert-danger" style="display: none;"></div>
                        <button type="submit" class="btn btn-primary w-100 mb-3">
                            <span id="loginBtnText">Đăng nhập</span>
                            <span id="loginSpinner" class="spinner-border spinner-border-sm d-none"></span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap & Font Awesome -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Login Script -->
    <script src="/Quanly/public/js/login.js"></script>
</body>
</html>
