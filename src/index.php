<?php
/**
 * Main application logic
 * Handles routing and includes the appropriate controller/view
 */

// Define the base path if not already defined
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Load configuration
$config = include_once BASE_PATH . '/config/app.php';

// Set error reporting based on config
if ($config['app']['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Start session if needed
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Basic routing
$request_uri = $_SERVER['REQUEST_URI'];
$script_name = $_SERVER['SCRIPT_NAME'];

// Remove the script name from the URI to get the route
$route = str_replace(dirname($script_name), '', $request_uri);

// Remove query string
$route = explode('?', $route)[0];

// Normalize the route
$route = trim($route, '/');

// Default route
if (empty($route)) {
    $route = 'home';
}

// Simple router
switch ($route) {
    case 'home':
    case '':
        include_once BASE_PATH . '/src/views/home.php';
        break;
    case 'production':
        include_once BASE_PATH . '/src/production.php';
        break;
    case 'reports':
        include_once BASE_PATH . '/src/reports.php';
        break;
    case 'shipments':
        include_once BASE_PATH . '/src/shipments.php';
        break;
    case 'archive':
        include_once BASE_PATH . '/src/archive.php';
        break;
    default:
        http_response_code(404);
        echo "<h1>404 Not Found</h1><p>The requested page could not be found.</p>";
        break;
}