<?php
/**
 * Database connection (PDO) and application constants.
 * Connection settings can be overridden with environment variables
 * (used by docker-compose); the defaults match a standard XAMPP install.
 */

$host     = getenv('DB_HOST') ?: 'localhost';
$dbname   = getenv('DB_NAME') ?: 'seed_inventory';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

// Seed packets below this quantity are flagged as low stock.
if (!defined('LOW_STOCK_THRESHOLD')) {
    define('LOW_STOCK_THRESHOLD', 5);
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // Log the real reason, show a generic message (no credentials leaked).
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('The inventory database is unavailable. Please check that MySQL is running.');
}
