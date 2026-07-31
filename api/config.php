<?php
/**
 * UEDF SENTINEL v5.0 - API Configuration
 * F4: CORS allowlist from CORS_ALLOWED_ORIGINS env var (no wildcard).
 * F8: security headers via shared include.
 */

require_once __DIR__ . '/../includes/security-headers.php';

sentinel_apply_cors();
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// F2: API key must be provided via env; fail closed with 500 if unset.
$__sentinel_mobile_api_key = $_ENV['SENTINEL_MOBILE_API_KEY']
    ?? getenv('SENTINEL_MOBILE_API_KEY')
    ?: ($_ENV['SENTINEL_API_KEY'] ?? getenv('SENTINEL_API_KEY'));
if (!$__sentinel_mobile_api_key) {
    error_log('FATAL: SENTINEL_MOBILE_API_KEY not set');
    http_response_code(500);
    exit('Server configuration error');
}
define('API_KEY', $__sentinel_mobile_api_key);
define('API_VERSION', 'v1.0');

// F3: DB credentials loaded from env; fail closed if unset.
require_once __DIR__ . '/../includes/db_config.php';
$__sentinel_db = sentinel_db_config();
define('DB_HOST', $__sentinel_db['host']);
define('DB_NAME', $__sentinel_db['name']);
define('DB_USER', $__sentinel_db['user']);
define('DB_PASS', $__sentinel_db['pass']);

// Response function
function sendResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode([
        'success' => $status >= 200 && $status < 300,
        'timestamp' => time(),
        'data' => $data
    ]);
    exit;
}

function sendError($message, $status = 400) {
    http_response_code($status);
    echo json_encode([
        'success' => false,
        'timestamp' => time(),
        'error' => $message
    ]);
    exit;
}

// Authenticate API request
function authenticate() {
    $headers = getallheaders();
    $apiKey = $headers['X-API-Key'] ?? $_GET['api_key'] ?? '';
    
    if ($apiKey !== API_KEY) {
        sendError('Unauthorized - Invalid API Key', 401);
    }
    
    return true;
}

// Get database connection
function getDB() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        return $pdo;
    } catch (PDOException $e) {
        sendError('Database connection failed: ' . $e->getMessage(), 500);
    }
}
?>
