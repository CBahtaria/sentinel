<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_config.php';
// Simple Export System — F3: DB credentials from env only.
if (session_status() == PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ?module=login'); exit; }

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="threats.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Date', 'Type', 'Severity', 'Level']);

try {
    $pdo = sentinel_pdo();
    $threats = $pdo->query("SELECT detected_at, threat_type, severity, threat_level FROM threats");
    foreach ($threats as $t) {
        fputcsv($output, $t);
    }
} catch (Exception $e) {
    fputcsv($output, ['Error', 'Database error', '', '']);
}
fclose($output);
?>
