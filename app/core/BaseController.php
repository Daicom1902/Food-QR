<?php

namespace App\Core;

/**
 * BaseController - Lớp Controller cơ sở
 * Cung cấp các phương thức chung cho tất cả controllers
 */

abstract class BaseController {
    protected $data = [];
    protected $routeParams = [];
    private const ADMIN_PERMISSION_SLUGS = ['quanly', 'admin', 'superadmin'];
    private const STAFF_OR_ADMIN_PERMISSION_SLUGS = ['quanly', 'admin', 'superadmin', 'nhanvien'];
    
    /**
     * Set route parameters
     */
    public function setRouteParams(array $params): void {
        $this->routeParams = $params;
    }

    /**
     * Load view
     */
    protected function view($viewPath, $data = []) {
        extract($data);
        $viewFile = __DIR__ . '/../views/' . $viewPath . '.php';
        
        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            throw new \Exception("View not found: {$viewPath}");
        }
    }

    /**
     * Trả về JSON response
     */
    protected function json($data, $statusCode = 200) {
        // Clear any previous output
        if (ob_get_level()) {
            ob_clean();
        }
        
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
        
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Trả về success response
     */
    protected function success($message, $data = null, $statusCode = 200) {
        $response = [
            'status' => 'success',
            'message' => $message
        ];
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        $this->json($response, $statusCode);
    }

    /**
     * Trả về error response
     */
    protected function error($message, $statusCode = 400) {
        $this->json([
            'status' => 'error',
            'message' => $message
        ], $statusCode);
    }

    /**
     * Lấy input từ request
     */
    protected function getInput() {
        $input = file_get_contents('php://input');
        return json_decode($input, true) ?? [];
    }

    /**
     * Lấy tham số từ route hoặc GET request
     */
    protected function getParam($key, $default = null) {
        return $this->routeParams[$key] ?? $_GET[$key] ?? $default;
    }

    /**
     * Lấy tham số từ POST request
     */
    protected function postParam($key, $default = null) {
        return $_POST[$key] ?? $default;
    }

    /**
     * Validate dữ liệu đầu vào
     */
    protected function validate($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            if (strpos($rule, 'required') !== false) {
                if (!isset($data[$field]) || trim($data[$field]) === '') {
                    $errors[$field] = "Trường {$field} là bắt buộc";
                }
            }
            
            if (strpos($rule, 'email') !== false) {
                if (isset($data[$field]) && !filter_var($data[$field], FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = "Email không hợp lệ";
                }
            }
            
            if (preg_match('/min:(\d+)/', $rule, $matches)) {
                $min = $matches[1];
                if (isset($data[$field]) && strlen($data[$field]) < $min) {
                    $errors[$field] = "Trường {$field} phải có ít nhất {$min} ký tự";
                }
            }
            
            if (preg_match('/max:(\d+)/', $rule, $matches)) {
                $max = $matches[1];
                if (isset($data[$field]) && strlen($data[$field]) > $max) {
                    $errors[$field] = "Trường {$field} không được vượt quá {$max} ký tự";
                }
            }
        }
        
        return empty($errors) ? true : $errors;
    }

    /**
     * Redirect đến URL khác
     */
    protected function redirect($url) {
        header("Location: {$url}");
        exit;
    }

    protected function ensureAuthenticated(bool $redirectToLogin = false): void {
        $this->ensureSessionStarted();
        if (!isset($_SESSION['user_id'])) {
            if ($redirectToLogin) {
                header('Location: /Quanly/public/login');
                exit;
            }
            $this->error('Chưa đăng nhập', 401);
        }
    }

    protected function requireAdmin(bool $redirectToLogin = false): void {
        $this->ensureRole(self::ADMIN_PERMISSION_SLUGS, $redirectToLogin);
    }

    protected function requireStaffOrAdmin(bool $redirectToLogin = false): void {
        $this->ensureRole(self::STAFF_OR_ADMIN_PERMISSION_SLUGS, $redirectToLogin);
    }

    /**
     * Kiểm tra user hiện tại có phải admin không
     */
    protected function isAdmin(): bool {
        $this->ensureSessionStarted();
        $permissions = $this->getPermissionSlugs();
        return !empty(array_intersect(self::ADMIN_PERMISSION_SLUGS, $permissions));
    }

    private function ensureRole(array $allowedPermissions, bool $redirectToLogin): void {
        $this->ensureAuthenticated($redirectToLogin);
        $allowed = $this->normalizeRoleList($allowedPermissions);
        $permissions = $this->getPermissionSlugs();

        if (empty(array_intersect($allowed, $permissions))) {
            if ($redirectToLogin) {
                http_response_code(403);
                $message = 'Bạn không có quyền truy cập trang này.';
                $requiredPermission = implode(', ', $allowedPermissions);
                require __DIR__ . '/../views/errors/403.php';
                exit;
            }
            $this->error('Không có quyền truy cập', 403);
        }
    }

    private function ensureSessionStarted(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    private function getPermissionSlugs(): array {
        $this->ensureSessionStarted();
        $slugs = $_SESSION['permission_slugs'] ?? [];

        if (!is_array($slugs)) {
            $slugs = [];
        }

        if (empty($slugs) && !empty($_SESSION['role'])) {
            $slugs[] = $this->normalizeRoleSlug($_SESSION['role']);
        }

        return array_values(array_filter(array_map([$this, 'normalizeRoleSlug'], $slugs)));
    }

    private function normalizeRoleList(array $roles): array {
        return array_map(function ($role) {
            return $this->normalizeRoleSlug($role);
        }, $roles);
    }

    private function normalizeRoleSlug(?string $role): string {
        $value = trim(mb_strtolower((string)$role));
        
        // Vietnamese character mapping
        $vietnamese = [
            'à','á','ạ','ả','ã','â','ầ','ấ','ậ','ẩ','ẫ','ă','ằ','ắ','ặ','ẳ','ẵ',
            'è','é','ẹ','ẻ','ẽ','ê','ề','ế','ệ','ể','ễ',
            'ì','í','ị','ỉ','ĩ',
            'ò','ó','ọ','ỏ','õ','ô','ồ','ố','ộ','ổ','ỗ','ơ','ờ','ớ','ợ','ở','ỡ',
            'ù','ú','ụ','ủ','ũ','ư','ừ','ứ','ự','ử','ữ',
            'ỳ','ý','ỵ','ỷ','ỹ',
            'đ'
        ];
        $ascii = [
            'a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a',
            'e','e','e','e','e','e','e','e','e','e','e',
            'i','i','i','i','i',
            'o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o',
            'u','u','u','u','u','u','u','u','u','u','u',
            'y','y','y','y','y',
            'd'
        ];
        
        $value = str_replace($vietnamese, $ascii, $value);
        return preg_replace('/[^a-z0-9]/', '', $value);
    }

    /**
     * Kiểm tra phương thức request
     */
    protected function isGet() {
        return $_SERVER['REQUEST_METHOD'] === 'GET';
    }

    protected function isPost() {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function isPut() {
        return $_SERVER['REQUEST_METHOD'] === 'PUT';
    }

    protected function isDelete() {
        return $_SERVER['REQUEST_METHOD'] === 'DELETE';
    }

    /**
     * Lấy request method
     */
    protected function getMethod() {
        return $_SERVER['REQUEST_METHOD'];
    }

    /**
     * Sanitize input
     */
    protected function sanitize($input) {
        if (is_array($input)) {
            return array_map([$this, 'sanitize'], $input);
        }
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }
}
