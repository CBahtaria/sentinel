<?php
/**
 * SENTINEL v5.0 - Central database configuration
 * Fail-closed loader for DB credentials. NEVER falls back to defaults.
 *
 * Reads from environment (in preference order):
 *   - DB_HOST / DB_USER / DB_PASS / DB_NAME
 *   - SENTINEL_DB_HOST / SENTINEL_DB_USER / SENTINEL_DB_PASS / SENTINEL_DB_NAME
 *
 * DB_PASS is allowed to be an empty string (some setups use socket auth),
 * but the variable MUST be explicitly set. Unset = fatal.
 */

if (!function_exists('sentinel_db_config')) {
    function sentinel_db_config(): array {
        $host = $_ENV['DB_HOST'] ?? getenv('DB_HOST')
            ?: ($_ENV['SENTINEL_DB_HOST'] ?? getenv('SENTINEL_DB_HOST'));
        $user = $_ENV['DB_USER'] ?? getenv('DB_USER')
            ?: ($_ENV['SENTINEL_DB_USER'] ?? getenv('SENTINEL_DB_USER'));
        $name = $_ENV['DB_NAME'] ?? getenv('DB_NAME')
            ?: ($_ENV['SENTINEL_DB_NAME'] ?? getenv('SENTINEL_DB_NAME'));

        // DB_PASS may be empty string legitimately, but must be present.
        $pass = null;
        foreach (['DB_PASS', 'SENTINEL_DB_PASS'] as $key) {
            if (array_key_exists($key, $_ENV)) {
                $pass = $_ENV[$key];
                break;
            }
            $env = getenv($key);
            if ($env !== false) {
                $pass = $env;
                break;
            }
        }

        if (!$host || !$user || $pass === null || !$name) {
            error_log('FATAL: Database environment variables missing');
            if (!headers_sent()) {
                http_response_code(500);
            }
            exit('Database configuration error');
        }

        return [
            'host' => $host,
            'user' => $user,
            'pass' => $pass,
            'name' => $name,
        ];
    }
}

if (!function_exists('sentinel_pdo')) {
    function sentinel_pdo(): PDO {
        static $pdo = null;
        if ($pdo instanceof PDO) {
            return $pdo;
        }
        $cfg = sentinel_db_config();
        $dsn = "mysql:host={$cfg['host']};dbname={$cfg['name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    }
}
