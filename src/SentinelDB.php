<?php
require_once __DIR__ . '/../includes/db_config.php';

/**
 * SENTINEL - Database singleton (F3: no hardcoded credentials).
 * Credentials load exclusively from environment via sentinel_db_config().
 * Missing env vars fail closed with HTTP 500.
 */
class SentinelDB {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        try {
            $this->pdo = sentinel_pdo();
        } catch (PDOException $e) {
            error_log('FATAL: Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            exit('Database connection error');
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance->pdo;
    }
}
