<?php
/**
 * Front Controller  
 * Entry point cho toàn bộ ứng dụng
 */

// Start output buffering to catch any unwanted output
ob_start();

require_once __DIR__ . '/../bootstrap.php';

use App\Core\Router;

$router = new Router();

// ============================================================================
// API ROUTES
// ============================================================================

$router->post('/Quanly/public/api/auth/login', 'AuthController@login');
$router->post('/Quanly/public/api/auth/logout', 'AuthController@logout');
$router->get('/Quanly/public/api/auth/me', 'AuthController@me');

// Users API
$router->get('/Quanly/public/api/users', 'UserController@index');
$router->get('/Quanly/public/api/users/{id}', 'UserController@show');
$router->post('/Quanly/public/api/users', 'UserController@store');
$router->put('/Quanly/public/api/users/{id}', 'UserController@update');
$router->delete('/Quanly/public/api/users/{id}', 'UserController@destroy');
$router->post('/Quanly/public/api/users/{id}/change-password', 'UserController@changePassword');
$router->get('/Quanly/public/api/users/search', 'UserController@search');

// Menu API
$router->get('/Quanly/public/api/menu', 'MenuController@index');
$router->get('/Quanly/public/api/menu/statuses', 'MenuController@getStatuses');
$router->get('/Quanly/public/api/menu/search', 'MenuController@search');
$router->get('/Quanly/public/api/menu/{id}', 'MenuController@show');
$router->post('/Quanly/public/api/menu', 'MenuController@store');
$router->put('/Quanly/public/api/menu/{id}', 'MenuController@update');
$router->delete('/Quanly/public/api/menu/{id}', 'MenuController@destroy');

// Customer Menu API
$router->get('/Quanly/public/api/customer/menu', 'CustomerMenuController@index');
$router->get('/Quanly/public/api/customer/cart', 'CustomerCartController@get');
$router->post('/Quanly/public/api/customer/cart/add', 'CustomerCartController@add');
$router->post('/Quanly/public/api/customer/cart/update', 'CustomerCartController@updateQuantity');
$router->post('/Quanly/public/api/customer/cart/remove', 'CustomerCartController@remove');
$router->post('/Quanly/public/api/customer/cart/clear', 'CustomerCartController@clear');
$router->post('/Quanly/public/api/customer/cart/update-note', 'CustomerCartController@updateNote');
$router->post('/Quanly/public/api/customer/cart/submit', 'CustomerCartController@submit');
// Customer Order Form API
$router->post('/Quanly/public/api/customer/order-form/submit', 'CustomerOrderFormController@submit');
$router->get('/Quanly/public/api/customer/order-form', 'CustomerOrderFormController@get');
$router->get('/Quanly/public/api/customer/table-orders', 'CustomerOrderFormController@getTableOrders');
$router->get('/Quanly/public/api/customer/check-payment-status', 'CustomerOrderFormController@checkPaymentStatus');
// Customer Order Management APIs (only for pending orders)
$router->delete('/Quanly/public/api/customer/order-form/{id}/cancel', 'CustomerOrderFormController@cancelOrder');
$router->delete('/Quanly/public/api/customer/order-form/{orderId}/items/{itemId}', 'CustomerOrderFormController@removeItem');
$router->put('/Quanly/public/api/customer/order-form/{orderId}/items/{itemId}', 'CustomerOrderFormController@updateItemQuantity');
$router->put('/Quanly/public/api/customer/order-form/{id}/status', 'CustomerOrderFormController@updateStatus');

// Tables API
$router->get('/Quanly/public/api/tables', 'TableController@index');
$router->get('/Quanly/public/api/tables/{id}', 'TableController@show');
$router->post('/Quanly/public/api/tables', 'TableController@store');
$router->put('/Quanly/public/api/tables/{id}', 'TableController@update');
$router->delete('/Quanly/public/api/tables/{id}', 'TableController@destroy');
$router->post('/Quanly/public/api/tables/{id}/checkout', 'TableController@checkout');
$router->get('/Quanly/public/api/orders/summaries', 'TableController@orderSummaries');

// MoMo Payment Callback
$router->get('/Quanly/public/api/momo/return', 'TableController@momoReturn');

// Category API
$router->get('/Quanly/public/api/categories', 'CategoryController@index');
$router->get('/Quanly/public/api/categories/search', 'CategoryController@search');
$router->get('/Quanly/public/api/categories/{id}', 'CategoryController@show');
$router->post('/Quanly/public/api/categories', 'CategoryController@store');
$router->put('/Quanly/public/api/categories/{id}', 'CategoryController@update');
$router->delete('/Quanly/public/api/categories/{id}', 'CategoryController@destroy');

// Payment API
$router->get('/Quanly/public/api/payments', 'PaymentController@index');
$router->get('/Quanly/public/api/payments/statistics', 'PaymentController@statistics');
$router->get('/Quanly/public/api/payments/report', 'PaymentController@report');
$router->get('/Quanly/public/api/payments/bestsellers', 'PaymentController@bestsellers');
$router->get('/Quanly/public/api/payments/{id}', 'PaymentController@show');

// ============================================================================
// WEB ROUTES (VIEW PAGES)
// ============================================================================

$router->get('/Quanly/public/login', 'ViewController@loginPage');

$router->get('/Quanly/public/', function () {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['user_id'])) {
        redirect('/Quanly/public/login');
    } else {
        // Chuyển hướng sang Orders thay vì Dashboard
        redirect('/Quanly/public/admin/orders');
    }
});

$router->get('/Quanly/public/admin/dashboard', 'ViewController@dashboard');
$router->get('/Quanly/public/admin/menu', 'ViewController@menuPage');
$router->get('/Quanly/public/admin/categories', 'ViewController@categoriesPage');
$router->get('/Quanly/public/admin/tables', 'ViewController@tablesPage');
$router->get('/Quanly/public/admin/orders', 'ViewController@ordersPage');
$router->get('/Quanly/public/admin/users', 'ViewController@usersPage');
$router->get('/Quanly/public/admin/reports', 'ViewController@reportsPage');
$router->get('/Quanly/public/admin/payments', 'ViewController@paymentsPage');
$router->get('/Quanly/public/admin/settings', 'ViewController@settingsPage');

$router->get('/Quanly/public/customer/menu', 'ViewController@customerMenu');
$router->get('/Quanly/public/customer/cart', 'ViewController@customerCart');
$router->get('/Quanly/public/customer/customerorderform', 'ViewController@customerOrderForm');
$router->get('/Quanly/public/customer/payment-completed', 'ViewController@paymentCompleted');

// ============================================================================
// DISPATCH
// ============================================================================

try {
    $router->dispatch();
} catch (\Throwable $e) {
    error_log('Router error: ' . $e->getMessage());

    if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Internal server error'
        ], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(500);
        echo '<h1>Server Error</h1>';
        echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    }
}
