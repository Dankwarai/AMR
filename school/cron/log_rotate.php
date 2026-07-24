<?php
/**
 * Log Rotation — Run daily: 0 3 * * * php /path/to/school/cron/log_rotate.php
 *
 * Rotates PHP error log and deletes archives older than 30 days.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

$logDir = __DIR__ . '/../storage/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

// Determine PHP error log path
$errorLog = ini_get('error_log') ?: '/var/log/php_errors.log';

if ($errorLog && file_exists($errorLog) && filesize($errorLog) > 0) {
    $archive = $logDir . '/error_' . date('Y-m-d') . '.log';
    copy($errorLog, $archive);
    file_put_contents($errorLog, ''); // truncate
    echo "[" . date('Y-m-d H:i:s') . "] Rotated: {$errorLog} → {$archive}\n";
}

// Clean up archives older than 30 days
$cutoff = strtotime('-30 days');
foreach (glob($logDir . '/error_*.log') as $f) {
    if (filemtime($f) < $cutoff) {
        unlink($f);
        echo "[" . date('Y-m-d H:i:s') . "] Deleted old log: {$f}\n";
    }
}

echo "[" . date('Y-m-d H:i:s') . "] Log rotation complete.\n";
