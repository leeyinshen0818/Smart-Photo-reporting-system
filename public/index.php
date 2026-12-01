<?php
// Set timezone to Malaysia time
date_default_timezone_set('Asia/Kuala_Lumpur');

// Basic Router
$uri = trim($_SERVER['REQUEST_URI'], '/');
// Remove query parameters for routing
$uri = parse_url($uri, PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

require_once '../app/core/Controller.php';
require_once '../app/core/Model.php';
require_once '../app/controllers/UserController.php';
require_once '../app/models/User.php';
require_once '../app/core/Autoload.php';

use App\Controllers\UserController;

$controller = new UserController();

if ($uri === '' && $method === 'GET') {
    $controller->index();
} elseif ($uri === 'generate-receipt' && $method === 'POST') {
    $controller->generateReceipt();
} elseif ($uri === 'sales' && $method === 'GET') {
    $controller->sales();
} elseif (preg_match('/^remove-order\/(\d+)$/', $uri, $matches) && $method === 'POST') {
    $controller->removeOrder($matches[1]);
} elseif ($uri === 'reports' && $method === 'GET') {
    $controller->reports();
} elseif (preg_match('/^view-order\/(\d+)$/', $uri, $matches)) {
    $controller->viewOrder($matches[1]);
} elseif (preg_match('/^edit-order\/(\d+)$/', $uri, $matches) && $method === 'GET') {
    $controller->editOrder($matches[1]);
} elseif (preg_match('/^update-order\/(\d+)$/', $uri, $matches) && $method === 'POST') {
    $controller->updateOrder($matches[1]);
} elseif ($uri === 'products' && $method === 'GET') {
    $controller->products();
} elseif ($uri === 'add-product' && $method === 'POST') {
    $controller->addProduct();
} elseif ($uri === 'add-category' && $method === 'POST') {
    $controller->addCategory();
} elseif (preg_match('/^remove-product\/(\d+)$/', $uri, $matches) && $method === 'POST') {
    $controller->removeProduct($matches[1]);
} elseif (preg_match('/^remove-category\/(\d+)$/', $uri, $matches) && $method === 'POST') {
    $controller->removeCategory($matches[1]);
} elseif ($uri === 'update-category' && $method === 'POST') {
    $controller->updateCategory();
} elseif ($uri === 'update-product' && $method === 'POST') {
    $controller->updateProduct();
} elseif ($uri === 'get-types' && $method === 'GET') {
    $controller->getTypes();
} elseif ($uri === 'get-subtypes' && $method === 'GET') {
    $controller->getSubtypes();
} elseif ($uri === 'add-quick-product' && $method === 'POST') {
    $controller->addQuickProduct();
} elseif (preg_match('/^remove-quick-product\/(\d+)$/', $uri, $matches) && $method === 'POST') {
    $controller->removeQuickProduct($matches[1]);
} elseif ($uri === 'download-report' && $method === 'POST') {
    $controller->downloadReport();
} else {
    http_response_code(404);
    echo "Page not found.";
}
