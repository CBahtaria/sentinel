<?php
require_once __DIR__ . '/db_config.php';

/**
 * Legacy DB bootstrap (F3: no hardcoded credentials).
 * Provides both mysqli ($conn) and PDO ($pdo) handles.
 * Credentials come from environment; missing vars fail closed.
 */

$sentinel_db_cfg = sentinel_db_config();

$conn = @new mysqli(
    $sentinel_db_cfg['host'],
    $sentinel_db_cfg['user'],
    $sentinel_db_cfg['pass'],
    $sentinel_db_cfg['name']
);

if ($conn->connect_error) {
    error_log('FATAL: mysqli connection failed: ' . $conn->connect_error);
    http_response_code(500);
    exit('Database connection error');
}
$conn->set_charset('utf8mb4');

try {
    $pdo = sentinel_pdo();
} catch (PDOException $e) {
    error_log('FATAL: PDO connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Database connection error');
}
