<?php
// Test API endpoint
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Testing API Setup</h2>";

// Test 1: Check bootstrap
echo "<h3>1. Testing Bootstrap</h3>";
try {
    require_once __DIR__ . '/../bootstrap.php';
    echo "✓ Bootstrap loaded<br>";
} catch (Exception $e) {
    echo "✗ Bootstrap error: " . $e->getMessage() . "<br>";
    die();
}

// Test 2: Check Router
echo "<h3>2. Testing Router</h3>";
try {
    $router = new App\Core\Router();
    echo "✓ Router created<br>";
} catch (Exception $e) {
    echo "✗ Router error: " . $e->getMessage() . "<br>";
}

// Test 3: Check AuthController
echo "<h3>3. Testing AuthController</h3>";
try {
    $controller = new App\Controllers\AuthController();
    echo "✓ AuthController created<br>";
} catch (Exception $e) {
    echo "✗ AuthController error: " . $e->getMessage() . "<br>";
}

// Test 4: Check User Model
echo "<h3>4. Testing User Model</h3>";
try {
    $user = new App\Models\User();
    echo "✓ User model created<br>";
} catch (Exception $e) {
    echo "✗ User model error: " . $e->getMessage() . "<br>";
}

// Test 5: Check Database
echo "<h3>5. Testing Database Connection</h3>";
try {
    $db = App\Core\Database::getInstance();
    $conn = $db->getConnection();
    if ($conn) {
        echo "✓ Database connected<br>";
    } else {
        echo "✗ Database connection failed<br>";
    }
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage() . "<br>";
}

echo "<h3>All Tests Complete</h3>";
echo "<p><a href='/Quanly/public/login'>Go to Login</a></p>";
