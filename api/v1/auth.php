<?php
require_once __DIR__ . '/../../includes/security-headers.php';
require_once __DIR__ . '/../../includes/db_config.php';

sentinel_apply_cors();
header('Content-Type: application/json');

/**
 * F3: DB credentials from environment only. No root/empty-password fallback.
 * F8: security headers applied via security-headers.php include.
 */
function getDB(): ?PDO {
    try {
        return sentinel_pdo();
    } catch (Throwable $e) {
        error_log('api/v1/auth getDB failed: ' . $e->getMessage());
        return null;
    }
}

function sendResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
}
