<?php

namespace App;

class Migrator
{
    private \PDO $db;
    private string $migrationsDir;
    private string $table = 'migrations';

    public function __construct(?\PDO $db = null)
    {
        $this->db = $db ?? \Database::connect();
        $this->migrationsDir = dirname(__DIR__) . '/database/migrations';
        $this->ensureMigrationsTable();
    }

    public function run(): array
    {
        $ran = $this->getRan();
        $files = glob($this->migrationsDir . '/*.sql');
        sort($files);

        $results = [];

        foreach ($files as $file) {
            $name = basename($file);

            if (in_array($name, $ran, true)) {
                continue;
            }

            $sql = file_get_contents($file);
            if (empty(trim($sql))) {
                continue;
            }

            try {
                $this->db->exec($sql);
                $this->markRan($name);
                $results[] = ['name' => $name, 'status' => 'ran'];
            } catch (\PDOException $e) {
                $results[] = ['name' => $name, 'status' => 'error', 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function ensureMigrationsTable(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS {$this->table} (
                id INT AUTO_INCREMENT PRIMARY KEY,
                migration VARCHAR(255) NOT NULL,
                ran_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY (migration)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    private function getRan(): array
    {
        $stmt = $this->db->query("SELECT migration FROM {$this->table} ORDER BY id");
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    private function markRan(string $name): void
    {
        $stmt = $this->db->prepare("INSERT INTO {$this->table} (migration) VALUES (?)");
        $stmt->execute([$name]);
    }
}
