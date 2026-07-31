<?php
/**
 * SENTINEL v5.0 - Common security headers
 * Include this at the top of every API endpoint and rendered page.
 *
 * Sets:
 *   - CSP (deny by default, no inline)
 *   - X-Content-Type-Options
 *   - X-Frame-Options (deny iframing entirely)
 *   - Referrer-Policy
 *   - Permissions-Policy (deny camera/mic/geo)
 *   - HSTS in production
 *   - display_errors gating via SENTINEL_DEBUG=1
 */

// Error display gating. Debug must be explicit; default is off.
$sentinel_debug = ($_ENV['SENTINEL_DEBUG'] ?? getenv('SENTINEL_DEBUG') ?? 'false');
if ($sentinel_debug === '1' || $sentinel_debug === 'true') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
    ini_set('log_errors', '1');
}

if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'");
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: no-referrer");
    header("Permissions-Policy: camera=(), microphone=(), geolocation=()");

    // HSTS only when served over HTTPS.
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
    }
}

/**
 * Apply a strict CORS allowlist to the current response.
 * Reads CORS_ALLOWED_ORIGINS (comma-separated) or SENTINEL_CORS_ORIGINS.
 * Never emits a wildcard. Requests from unknown origins get the first
 * allowed origin as the ACAO header, which the browser will reject.
 */
function sentinel_apply_cors(): void {
    $env = $_ENV['CORS_ALLOWED_ORIGINS']
        ?? getenv('CORS_ALLOWED_ORIGINS')
        ?? ($_ENV['SENTINEL_CORS_ORIGINS'] ?? getenv('SENTINEL_CORS_ORIGINS'))
        ?? 'https://sentinel.brtinc.dev';
    $allowed = array_values(array_filter(array_map('trim', explode(',', $env))));
    if (empty($allowed)) {
        return;
    }
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (in_array($origin, $allowed, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Vary: Origin');
    } else {
        // Fail closed: echo the primary allowed origin so unknown origins are rejected client-side.
        header('Access-Control-Allow-Origin: ' . $allowed[0]);
        header('Vary: Origin');
    }
}
