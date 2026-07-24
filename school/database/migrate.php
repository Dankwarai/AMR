<?php
/**
 * Simple migration runner.
 * Usage: php database/migrate.php
 *
 * Tracks applied migrations in a `migrations` table.
 * Only runs .sql files from database/migrations/ that haven't been applied.
 */

define('MIGRATIONS_DIR', __DIR__ . '/migrations');

// Load .env file so DB credentials are available
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (str_contains($line, '=')) {
            [$key, $val] = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val);
            // Strip optional quotes
            if ((str_starts_with($val, '"') && str_ends_with($val, '"'))
                || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
                $val = substr($val, 1, -1);
            }
            if ($key && !getenv($key)) {
                putenv("$key=$val");
            }
        }
    }
}

// Bootstrap the app to get DB connection
$dbConfig = require __DIR__ . '/../config/database.php';

// Map config keys (file uses 'host','db','user','pass'; PDO expects 'host','database','username','password')
$host     = $dbConfig['host'] ?? getenv('DB_HOST') ?: 'localhost';
$database = $dbConfig['db']   ?? getenv('DB_DATABASE') ?: 'school_db';
$username = $dbConfig['user'] ?? getenv('DB_USERNAME') ?: 'root';
$password = $dbConfig['pass'] ?? getenv('DB_PASSWORD') ?: '';
$charset  = $dbConfig['charset'] ?? getenv('DB_CHARSET') ?: 'utf8mb4';

$dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', $host, $database, $charset);

try {
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE               => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE    => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
    ]);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage() . "\n");
}

// Create migrations tracking table if not exists
$pdo->exec("
    CREATE TABLE IF NOT EXISTS migrations (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        migration   VARCHAR(200) NOT NULL UNIQUE,
        batch       INT UNSIGNED NOT NULL DEFAULT 1,
        executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// Get applied migrations
$applied = $pdo->query("SELECT migration FROM migrations")->fetchAll(PDO::FETCH_COLUMN);
$applied = array_flip($applied);

// Get migration files
$files = glob(MIGRATIONS_DIR . '/*.sql');
sort($files);

$batch = (int)$pdo->query("SELECT COALESCE(MAX(batch), 0) FROM migrations")->fetchColumn() + 1;
$count = 0;

echo "Migration Runner\n";
echo str_repeat('-', 60) . "\n";

foreach ($files as $file) {
    $name = basename($file);

    if (isset($applied[$name])) {
        echo "  [SKIP] {$name}\n";
        continue;
    }

    $sql = file_get_contents($file);
    if (empty(trim($sql))) {
        echo "  [SKIP] {$name} (empty)\n";
        continue;
    }

    try {
        // Split by semicolons for multi-statement files.
        // NOTE: We do NOT wrap in a transaction because DDL (CREATE VIEW,
        // ALTER TABLE, etc.) causes implicit commits in MySQL.
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            fn($s) => !empty($s)
        );

        foreach ($statements as $stmt) {
            if (stripos($stmt, 'DELIMITER') === 0) continue;
            // Split on GO (SQL Server style, used in some migrations)
            if (strtoupper($stmt) === 'GO') continue;
            $pdo->exec($stmt . ';');
        }

        // Record migration
        $stmt = $pdo->prepare("INSERT INTO migrations (migration, batch) VALUES (?, ?)");
        $stmt->execute([$name, $batch]);

        echo "  [OK]   {$name}\n";
        $count++;
    } catch (Exception $e) {
        echo "  [FAIL] {$name}: " . $e->getMessage() . "\n";
        exit(1);
    }
}

echo str_repeat('-', 60) . "\n";
echo "  {$count} migration(s) applied in batch #{$batch}\n";
