<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

class MigrationRunner
{
    private Connection $connection;
    private string $migrationsDir;

    public function __construct(?Connection $connection = null, ?string $migrationsDir = null)
    {
        $this->connection = $connection ?? new Connection();
        $this->migrationsDir = $migrationsDir ?? __DIR__ . '/../../database/migrations';
    }

    public function runUp(): array
    {
        $this->connection->acquireLock('migration_runner_lock', 15);

        try {
            $pdo = $this->connection->getPdo();
            $this->ensureMigrationsTable($pdo);

            $executed = $this->getExecutedMigrations($pdo);
            $files = glob($this->migrationsDir . '/*.php');
            sort($files);

            $batch = $this->getNextBatchNumber($pdo);
            $ran = [];

            foreach ($files as $file) {
                $name = basename($file, '.php');
                if (in_array($name, $executed, true)) {
                    continue;
                }

                $migration = require $file;
                if (!$migration instanceof Migration) {
                    continue;
                }

                $migration->up($pdo);

                $stmt = $pdo->prepare("INSERT INTO migrations (migration, batch, executed_at) VALUES (:migration, :batch, :executed_at)");
                $stmt->execute([
                    'migration' => $name,
                    'batch' => $batch,
                    'executed_at' => date('Y-m-d H:i:s'),
                ]);

                $ran[] = $name;
            }

            return $ran;
        } finally {
            $this->connection->releaseLock('migration_runner_lock');
        }
    }

    public function rollback(): array
    {
        $this->connection->acquireLock('migration_runner_lock', 15);

        try {
            $pdo = $this->connection->getPdo();
            $this->ensureMigrationsTable($pdo);

            $lastBatch = $this->getLastBatchNumber($pdo);
            if ($lastBatch === 0) {
                return [];
            }

            $stmt = $pdo->prepare("SELECT migration FROM migrations WHERE batch = :batch ORDER BY id DESC");
            $stmt->execute(['batch' => $lastBatch]);
            $migrations = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $rolledBack = [];

            foreach ($migrations as $name) {
                $migrationName = is_array($name) ? ($name['migration'] ?? '') : (string)$name;
                $file = $this->migrationsDir . '/' . $migrationName . '.php';
                if (file_exists($file)) {
                    $migration = require $file;
                    if ($migration instanceof Migration) {
                        $migration->down($pdo);
                    }
                }

                $delStmt = $pdo->prepare("DELETE FROM migrations WHERE migration = :migration");
                $delStmt->execute(['migration' => $migrationName]);

                $rolledBack[] = $migrationName;
            }

            return $rolledBack;
        } finally {
            $this->connection->releaseLock('migration_runner_lock');
        }
    }

    private function ensureMigrationsTable(object $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS migrations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            migration VARCHAR(255) NOT NULL,
            batch INT NOT NULL,
            executed_at VARCHAR(19) NOT NULL
        )";

        $driver = method_exists($pdo, 'getAttribute') ? $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';
        if ($driver === 'mysql') {
            $sql = "CREATE TABLE IF NOT EXISTS migrations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                migration VARCHAR(255) NOT NULL,
                batch INT NOT NULL,
                executed_at VARCHAR(19) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        }

        $pdo->exec($sql);
    }

    private function getExecutedMigrations(object $pdo): array
    {
        $stmt = $pdo->query("SELECT migration FROM migrations");
        if (!$stmt) {
            return [];
        }
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $result = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $result[] = (string)($row['migration'] ?? array_values($row)[0] ?? '');
            } elseif (is_string($row)) {
                $result[] = $row;
            }
        }
        return array_values(array_filter($result));
    }

    private function getNextBatchNumber(object $pdo): int
    {
        return $this->getLastBatchNumber($pdo) + 1;
    }

    private function getLastBatchNumber(object $pdo): int
    {
        $stmt = $pdo->query("SELECT MAX(batch) FROM migrations");
        return $stmt ? (int)$stmt->fetchColumn() : 0;
    }
}

