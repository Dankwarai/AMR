<?php
/**
 * Migration runner: php migrate.php
 *
 * Runs all pending SQL migration files from database/migrations/
 */

declare(strict_types=1);

define('ROOT', __DIR__);
define('APP',  ROOT . '/app');

// Load .env file (same logic as index.php)
$envFile = ROOT . '/.env';
if (!file_exists($envFile)) {
    fwrite(STDERR, "Missing .env file. Copy .env.example to .env and configure your database credentials.\n");
    exit(1);
}
$lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
foreach ($lines as $line) {
    if (str_starts_with(trim($line), '#')) continue;
    [$key, $val] = explode('=', $line, 2) + [null, ''];
    $key = trim($key);
    $val = trim($val);
    if ($key && !getenv($key)) {
        putenv("$key=$val");
        $_ENV[$key] = $val;
    }
}

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/autoload.php';
require __DIR__ . '/config/app.php';
require __DIR__ . '/app/Database.php';

try {
    $db = \Database::connect();
} catch (\PDOException $e) {
    echo " Database connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

$migrator = new \App\Migrator($db);
$results = $migrator->run();

if (empty($results)) {
    echo " Nothing to migrate.\n";
    exit(0);
}

$exitCode = 0;
foreach ($results as $r) {
    if ($r['status'] === 'ran') {
        echo " [OK] {$r['name']}\n";
    } else {
        echo " [FAIL] {$r['name']}: {$r['error']}\n";
        $exitCode = 1;
    }
}

echo "\nDone.\n";
exit($exitCode);
