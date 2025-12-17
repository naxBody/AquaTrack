<?php
/**
 * Main entry point for the application
 * This file serves as the front controller for the application
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define the base path
define('BASE_PATH', dirname(__DIR__));

// Autoload dependencies
if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
} else {
    // Manual loading if composer is not used
    spl_autoload_register(function ($class) {
        $file = BASE_PATH . '/src/' . str_replace('\\', '/', $class) . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    });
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

// Include the main application logic
include_once BASE_PATH . '/src/index.php';

?>