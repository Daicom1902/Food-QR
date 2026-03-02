<?php
/**
 * Bootstrap File
 * Khởi tạo ứng dụng và load các file cần thiết
 */

// Bật session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error handling
ini_set('display_errors', '1');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/error.log');
error_reporting(E_ALL);

// Timezone
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Autoloader
spl_autoload_register(function($className) {
    // Convert namespace to file path
    // App\Core\BaseController -> app/core/BaseController.php
    // App\Controllers\AuthController -> app/controllers/AuthController.php
    // App\Models\User -> app/models/User.php
    
    // Remove "App\" prefix if present
    if (strpos($className, 'App\\') === 0) {
        $className = substr($className, 4);
    }
    
    // Convert namespace separators to directory separators
    $className = str_replace('\\', '/', $className);
    
    // Build file path
    $file = __DIR__ . '/app/' . strtolower(dirname($className)) . '/' . basename($className) . '.php';
    
    if (file_exists($file)) {
        require_once $file;
        return;
    }
    
    // Fallback: try without namespace conversion (backward compatibility)
    $classNameOnly = basename($className);
    
    // Core classes
    $coreFile = __DIR__ . '/app/core/' . $classNameOnly . '.php';
    if (file_exists($coreFile)) {
        require_once $coreFile;
        return;
    }

    // Models
    $modelFile = __DIR__ . '/app/models/' . $classNameOnly . '.php';
    if (file_exists($modelFile)) {
        require_once $modelFile;
        return;
    }

    // Controllers
    $controllerFile = __DIR__ . '/app/controllers/' . $classNameOnly . '.php';
    if (file_exists($controllerFile)) {
        require_once $controllerFile;
        return;
    }
});

// Set CORS headers for API responses
if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');

    // Handle preflight requests
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
}

// Exception handler
set_exception_handler(function($e) {
    error_log('Exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    
    if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Server error: ' . $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo '<h1>Server Error</h1>';
        echo '<p>' . $e->getMessage() . '</p>';
    }
    exit;
});

// Helper functions
function asset($path) {
    return '/Quanly/public/' . ltrim($path, '/');
}

function url($path = '') {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    return $protocol . '://' . $host . '/Quanly/public/' . ltrim($path, '/');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function old($key, $default = '') {
    return $_SESSION['old'][$key] ?? $default;
}

function csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}
