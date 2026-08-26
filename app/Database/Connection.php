<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

class Connection
{
    private mixed $pdo = null;
    private array $config;
    private bool $autoMigrated = false;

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
                $this->pdo = new MemoryPdo($driver === 'memory' ? ':memory:' : null);
            } elseif ($driver === 'sqlite') {
                $path = $this->config['database'] ?? __DIR__ . '/../../storage/database.sqlite';
                if ($path === ':memory:' || $path === '') {
                    $path = __DIR__ . '/../../storage/database.sqlite';
                }
                $dir = dirname($path);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                $this->pdo = new PDO("sqlite:{$path}", null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
            } else {
                try {
                    $host = $this->config['host'] ?? '127.0.0.1';
                    $port = (int)($this->config['port'] ?? 3306);
                    $database = $this->config['database'] ?? 'forum_db';
                    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
                    $this->pdo = new PDO($dsn, $this->config['username'] ?? 'root', $this->config['password'] ?? '', [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]);
                } catch (\Throwable) {
                    $sqlitePath = __DIR__ . '/../../storage/database.sqlite';
                    $dir = dirname($sqlitePath);
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0755, true);
                    }
                    if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
                        $this->pdo = new PDO("sqlite:{$sqlitePath}", null, null, [
                            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        ]);
                    } else {
                        $this->pdo = new MemoryPdo();
                    }
                }
            }

            $this->ensureTablesExist();
        }

        return $this->pdo;
    }

    private function ensureTablesExist(): void
    {
        if ($this->autoMigrated || $this->pdo === null) {
            return;
        }
        $this->autoMigrated = true;

        if (defined('PHPUNIT_RUNNING') || (isset($_SERVER['SCRIPT_NAME']) && str_contains($_SERVER['SCRIPT_NAME'], 'runner.php'))) {
            return;
        }

        try {
            $hasRoles = false;
            if ($this->pdo instanceof MemoryPdo) {
                $rows = $this->pdo->getRows('roles');
                $hasRoles = !empty($rows);
            } else {
                $driver = method_exists($this->pdo, 'getAttribute') ? $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : '';
                if ($driver === 'sqlite') {
                    $stmt = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='roles'");
                    $hasRoles = (bool)($stmt ? $stmt->fetchColumn() : false);
                } else {
                    $stmt = $this->pdo->query("SHOW TABLES LIKE 'roles'");
                    $hasRoles = (bool)($stmt ? $stmt->fetchColumn() : false);
                }
            }

            if (!$hasRoles) {
                $runner = new MigrationRunner($this);
                $runner->runUp();

                if (file_exists(__DIR__ . '/../../database/seeders/DatabaseSeeder.php')) {
                    require_once __DIR__ . '/../../database/seeders/DatabaseSeeder.php';
                    $em = new EntityManager($this);
                    $seeder = new \Database\Seeders\DatabaseSeeder();
                    $seeder->run($em);
                }
            }
        } catch (\Throwable) {

        }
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
            return true;
        }

        try {
            $stmt = $this->getPdo()->prepare("SELECT GET_LOCK(:name, :timeout) AS acquired");
            $stmt->execute(['name' => $name, 'timeout' => $timeout]);
            $row = $stmt->fetch();
            return !empty($row['acquired']);
        } catch (\Throwable) {
            return true;
        }
    }

    public function releaseLock(string $name = 'migration_lock'): bool
    {
        if (($this->config['driver'] ?? 'sqlite') === 'sqlite') {
            return true;
        }

        try {
            $stmt = $this->getPdo()->prepare("SELECT RELEASE_LOCK(:name) AS released");
            $stmt->execute(['name' => $name]);
            $row = $stmt->fetch();
            return !empty($row['released']);
        } catch (\Throwable) {
            return true;
        }
    }
}
