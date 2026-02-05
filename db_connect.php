<?php
// Load environment variables
if (file_exists('.env')) {
    $env = parse_ini_file('.env');
} else {
    die("Environment file .env not found. Please create it from .env.example.");
}

// Database configuration from .env
$host = $env['DB_HOST'] ?? 'localhost';
$user = $env['DB_USER'] ?? 'root';
$password = $env['DB_PASSWORD'] ?? '';
$database = $env['DB_NAME'] ?? 'hospital_management_system';

// Application environment
$app_env = $env['APP_ENV'] ?? 'development';
$app_debug = $env['APP_DEBUG'] ?? true;

// Enable error reporting only in development
if ($app_env === 'development' && $app_debug) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Create database connection with error handling
$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    if ($app_env === 'development') {
        die("Connection failed: " . mysqli_connect_error());
    } else {
        die("Database connection error. Please contact administrator.");
    }
}

// Set charset for security
mysqli_set_charset($conn, 'utf8mb4');
?>
