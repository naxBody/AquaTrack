<?php
/**
 * Application Configuration File
 * Contains all the main configuration settings for the application
 */

return [
    // Application settings
    'app' => [
        'name' => 'My Application',
        'version' => '1.0.0',
        'environment' => $_ENV['APP_ENV'] ?? 'development',
        'debug' => filter_var($_ENV['APP_DEBUG'] ?? true, FILTER_VALIDATE_BOOLEAN),
        'url' => $_ENV['APP_URL'] ?? 'http://localhost',
        'timezone' => $_ENV['APP_TIMEZONE'] ?? 'UTC',
        'locale' => $_ENV['APP_LOCALE'] ?? 'en',
    ],

    // Database settings
    'database' => [
        'driver' => $_ENV['DB_DRIVER'] ?? 'mysql',
        'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
        'port' => $_ENV['DB_PORT'] ?? 3306,
        'database' => $_ENV['DB_DATABASE'] ?? '',
        'username' => $_ENV['DB_USERNAME'] ?? '',
        'password' => $_ENV['DB_PASSWORD'] ?? '',
        'charset' => $_ENV['DB_CHARSET'] ?? 'utf8mb4',
        'collation' => $_ENV['DB_COLLATION'] ?? 'utf8mb4_unicode_ci',
        'prefix' => $_ENV['DB_PREFIX'] ?? '',
    ],

    // Paths
    'paths' => [
        'public' => BASE_PATH . '/public',
        'assets' => BASE_PATH . '/assets',
        'src' => BASE_PATH . '/src',
        'controllers' => BASE_PATH . '/src/controllers',
        'models' => BASE_PATH . '/src/models',
        'views' => BASE_PATH . '/src/views',
        'utils' => BASE_PATH . '/src/utils',
        'tests' => BASE_PATH . '/tests',
        'docs' => BASE_PATH . '/docs',
        'config' => BASE_PATH . '/config',
    ]
];