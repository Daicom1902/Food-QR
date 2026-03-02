<?php
// Test submit cart directly
error_reporting(E_ALL);
ini_set('display_errors', 1);

$_POST['table_id'] = 1;

require_once __DIR__ . '/bootstrap.php';

use App\Controllers\CustomerCartController;

$controller = new CustomerCartController();
$controller->submit();
