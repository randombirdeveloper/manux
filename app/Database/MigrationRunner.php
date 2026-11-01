<?php

declare(strict_types=1);

namespace App\Database;

use App\Database\Dialects\DialectFactory;
use PDO;

class MigrationRunner
{
    private static array $migrationCache = [];
    private Connection $connection;
    private string $migrationsDir;

    public function __construct(?Connection $connection = null, ?string $migrationsDir = null)
    {
        $this->connection = $connection ?? new Connection();
        $this->migrationsDir = $migrationsDir ?? \App\Core\Path::database('migrations');
    }

    public function runUp(): array
    {
        if (!$this->connection->acquireLock('migration_runner_lock', 15)) {
            throw new \RuntimeException('Failed to acquire migration lock.');
        }

        try {
            $pdo = $this->connection->getPdo();
            $migrationDatabase = new MigrationDatabase($pdo);
            $this->ensureMigrationsTable($pdo);

            $executed = $this->getExecutedMigrations($pdo);
            $glob = glob($this->migrationsDir . '/*.php');
            $files = is_array($glob) ? $glob : [];
            sort($files);

            $batch = $this->getNextBatchNumber($pdo);
            $ran = [];

            foreach ($files as $file) {
                $name = basename($file, '.php');
                if (in_array($name, $executed, true)) {
                    continue;
                }

                $migration = self::$migrationCache[$file] ??= \App\Core\ConfigLoader::loadFile($file);
                if (!$migration instanceof Migration) {
                    continue;
                }

                $migration->up($migrationDatabase);

                $stmt = $pdo->prepare('INSERT INTO migrations (migration, batch, executed_at) VALUES (:migration, :batch, :executed_at)');
                if ($stmt !== false) {
                    $stmt->execute([
                        'migration' => $name,
                        'batch' => $batch,
                        'executed_at' => date('Y-m-d H:i:s'),
                    ]);
                }

                $ran[] = $name;
            }

            try {
                if ($migrationDatabase->hasTable('permissions') && $migrationDatabase->hasTable('role_permissions')) {
                    (new \App\Security\PermissionSynchronizer())->sync($this->connection);
                }
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }

            return $ran;
        } finally {
            $this->connection->releaseLock('migration_runner_lock');
        }
    }

    public function getConnection(): Connection
    {
        return $this->connection;
    }

    public function rollback(): array
    {
        if (!$this->connection->acquireLock('migration_runner_lock', 15)) {
            throw new \RuntimeException('Failed to acquire migration lock.');
        }

        try {
            $pdo = $this->connection->getPdo();
            $migrationDatabase = new MigrationDatabase($pdo);
            $this->ensureMigrationsTable($pdo);

            $lastBatch = $this->getLastBatchNumber($pdo);
            if ($lastBatch === 0) {
                return [];
            }

            $stmt = $pdo->prepare('SELECT migration FROM migrations WHERE batch = :batch ORDER BY id DESC');
            if ($stmt !== false) {
                $stmt->execute(['batch' => $lastBatch]);
                $migrations = (array)$stmt->fetchAll(PDO::FETCH_COLUMN);
            } else {
                $migrations = [];
            }

            $rolledBack = [];

            foreach ($migrations as $name) {
                $migrationName = is_array($name) ? ($name['migration'] ?? '') : (string)$name;
                $file = $this->migrationsDir . '/' . $migrationName . '.php';
                if (file_exists($file)) {
                    $migration = \App\Core\ConfigLoader::loadFile($file);
                    if ($migration instanceof Migration) {
                        $migration->down($migrationDatabase);
                    }
                }

                $delStmt = $pdo->prepare('DELETE FROM migrations WHERE migration = :migration');
                if ($delStmt !== false) {
                    $delStmt->execute(['migration' => $migrationName]);
                }

                $rolledBack[] = $migrationName;
            }

            return $rolledBack;
        } finally {
            $this->connection->releaseLock('migration_runner_lock');
        }
    }

    private function ensureMigrationsTable(PDO|MemoryPdo $pdo): void
    {
        $pdo->exec(DialectFactory::fromPdo($pdo)->compileCreateMigrationsTableSql());
    }

    private function getExecutedMigrations(PDO|MemoryPdo $pdo): array
    {
        $stmt = $pdo->query('SELECT migration FROM migrations');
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

    private function getNextBatchNumber(PDO|MemoryPdo $pdo): int
    {
        return $this->getLastBatchNumber($pdo) + 1;
    }

    private function getLastBatchNumber(PDO|MemoryPdo $pdo): int
    {
        $stmt = $pdo->query('SELECT MAX(batch) FROM migrations');
        return $stmt ? (int)$stmt->fetchColumn() : 0;
    }

    public function getPendingMigrations(): array
    {
        $pdo = $this->connection->getPdo();
        $this->ensureMigrationsTable($pdo);
        $executed = $this->getExecutedMigrations($pdo);

        $glob = glob($this->migrationsDir . '/*.php');
        $files = is_array($glob) ? $glob : [];
        sort($files);

        $pending = [];
        foreach ($files as $file) {
            $name = basename($file, '.php');
            if (in_array($name, $executed, true)) {
                continue;
            }

            $content = (string)file_get_contents($file);
            $hasDestructive = (bool)preg_match('/\b(DROP\s+TABLE|DROP\s+COLUMN|TRUNCATE)\b/i', $content);

            $pending[] = [
                'name' => $name,
                'file' => $file,
                'is_destructive' => $hasDestructive,
            ];
        }

        return $pending;
    }
}
