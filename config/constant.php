<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cart');

// User roles
define('ADMIN_ROLE', 'admin');
define('USER_ROLE', 'user');

// CSRF Token expiry in seconds (30 minutes)
define('CSRF_TOKEN_EXPIRY', 1800);

// Application paths
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', 'http://localhost/cart');
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');

// Application settings
define('PRODUCTS_PER_PAGE', 12);
define('ORDERS_PER_PAGE', 10);

// Security
define('DEFAULT_ROLE', 'customer');
//define('ADMIN_ROLE', 'admin');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// config/constant.php
define('HTTPS_ENABLED', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');

// Error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);