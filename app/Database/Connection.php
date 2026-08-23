<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use PDOException;

class Connection
{
    private mixed $pdo = null;
    private array $config;

    public function __construct(array|MemoryPdo|PDO $config = [])
    {
        if ($config instanceof PDO || $config instanceof MemoryPdo) {
            $this->pdo = $config;
            $this->config = ['driver' => 'memory'];
        } else {
            $this->config = $config ?: [
                'driver' => 'sqlite',
                'database' => __DIR__ . '/../../storage/database.sqlite',
            ];
        }
    }


    public function getPdo(): PDO|MemoryPdo
    {
        if ($this->pdo === null) {
            $driver = $this->config['driver'] ?? 'sqlite';
            $availableDrivers = class_exists(\PDO::class) ? PDO::getAvailableDrivers() : [];

            if (empty($availableDrivers) || $driver === 'memory') {
                $this->pdo = new MemoryPdo();
                return $this->pdo;
            }

            if ($driver === 'sqlite') {
                $path = $this->config['database'] ?? ':memory:';
                if ($path !== ':memory:') {
                    $dir = dirname($path);
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0755, true);
                    }
                }
                $this->pdo = new PDO("sqlite:{$path}", null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
            } else {
                $dsn = "mysql:host={$this->config['host']};port={$this->config['port']};dbname={$this->config['database']};charset=utf8mb4";
                $this->pdo = new PDO($dsn, $this->config['username'] ?? 'root', $this->config['password'] ?? '', [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
            }
        }

        return $this->pdo;
    }

    public function beginTransaction(): bool
    {
        return $this->getPdo()->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->getPdo()->commit();
    }

    public function rollBack(): bool
    {
        return $this->getPdo()->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->getPdo()->inTransaction();
    }

    public function acquireLock(string $name = 'migration_lock', int $timeout = 10): bool
    {
        if (($this->config['driver'] ?? 'sqlite') === 'sqlite') {
            return true; // SQLite handles single writer lock at file level
        }

        $stmt = $this->getPdo()->prepare("SELECT GET_LOCK(:name, :timeout) AS acquired");
        $stmt->execute(['name' => $name, 'timeout' => $timeout]);
        $row = $stmt->fetch();
        return !empty($row['acquired']);
    }

    public function releaseLock(string $name = 'migration_lock'): bool
    {
        if (($this->config['driver'] ?? 'sqlite') === 'sqlite') {
            return true;
        }

        $stmt = $this->getPdo()->prepare("SELECT RELEASE_LOCK(:name) AS released");
        $stmt->execute(['name' => $name]);
        $row = $stmt->fetch();
        return !empty($row['released']);
    }
}
