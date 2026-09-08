<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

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
            if (empty($config)) {
                $driver = $_ENV['DB_CONNECTION'] ?? 'mariadb';
                if ($driver === 'sqlite') {
                    $this->config = [
                        'driver'   => 'sqlite',
                        'database' => $_ENV['DB_DATABASE'] ?? __DIR__ . '/../../storage/database.sqlite',
                    ];
                } else {
                    $this->config = [
                        'driver'   => $driver,
                        'host'     => $_ENV['DB_HOST'] ?? '127.0.0.1',
                        'port'     => (int)($_ENV['DB_PORT'] ?? 3306),
                        'database' => $_ENV['DB_DATABASE'] ?? 'manux',
                        'username' => $_ENV['DB_USERNAME'] ?? 'forum_user',
                        'password' => $_ENV['DB_PASSWORD'] ?? '',
                    ];
                }
            } else {
                $this->config = $config;
            }
        }
    }

    public function getPdo(): PDO|MemoryPdo
    {
        if ($this->pdo === null) {
            $driver = $this->config['driver'] ?? ($_ENV['DB_CONNECTION'] ?? 'mariadb');
            $availableDrivers = class_exists(\PDO::class) ? PDO::getAvailableDrivers() : [];

            if ($driver === 'memory') {
                $this->pdo = new MemoryPdo(':memory:');
            } elseif ($driver === 'sqlite') {
                $path = $this->config['database'] ?? ':memory:';
                $dsn = ($path === ':memory:' || $path === '') ? 'sqlite::memory:' : "sqlite:{$path}";
                if ($path !== ':memory:' && $path !== '') {
                    $dir = dirname($path);
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0755, true);
                    }
                }
                $this->pdo = new PDO($dsn, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
            } else {
                $primaryHost = $this->config['host'] ?? $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1';
                $port = (int)($this->config['port'] ?? $_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: 3306);
                $database = $this->config['database'] ?? $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: 'manux';
                $username = !empty($this->config['username']) ? $this->config['username'] : ($_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: 'forum_user');
                $password = !empty($this->config['password']) ? $this->config['password'] : ($_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: '');

                $hostsToTry = array_values(array_unique([
                    $primaryHost,
                    '127.0.0.1',
                    'mariadb',
                    'localhost',
                ]));

                $connected = false;
                $lastException = null;

                foreach ($hostsToTry as $h) {
                    try {
                        $dsn = "mysql:host={$h};port={$port};dbname={$database};charset=utf8mb4";
                        $this->pdo = new PDO($dsn, $username, $password, [
                            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        ]);
                        $connected = true;
                        break;
                    } catch (\Throwable $ex) {
                        $lastException = $ex;
                        error_log("[Connection] Failed connecting to MariaDB host {$h}:{$port}: " . $ex->getMessage());
                    }
                }

                if (!$connected) {
                    $allowFallback = defined('PHPUNIT_RUNNING')
                        || (isset($_ENV['DB_FALLBACK_SQLITE']) && $_ENV['DB_FALLBACK_SQLITE'] === 'true');

                    if ($allowFallback) {
                        $sqlitePath = $this->config['database'] ?? ':memory:';
                        $dsn = ($sqlitePath === ':memory:' || $sqlitePath === '') ? 'sqlite::memory:' : "sqlite:{$sqlitePath}";
                        if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
                            $this->pdo = new PDO($dsn, null, null, [
                                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                            ]);
                        } else {
                            $this->pdo = new MemoryPdo();
                        }
                    } else {
                        $errMsg = $lastException->getMessage();
                        throw new \RuntimeException(
                            "MariaDB Connection Failed! Unable to connect to MariaDB database '{$database}' on host '{$primaryHost}:{$port}'. Error: [{$errMsg}]."
                        );
                    }
                }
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

    public function transactional(callable $callback): mixed
    {
        $pdo = $this->getPdo();
        if ($pdo->inTransaction()) {
            return $callback();
        }

        $pdo->beginTransaction();
        try {
            $result = $callback();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function acquireLock(string $name = 'migration_lock', int $timeout = 10): bool
    {
        if (($this->config['driver'] ?? 'sqlite') === 'sqlite') {
            return true;
        }

        try {
            $stmt = $this->getPdo()->prepare("SELECT GET_LOCK(:name, :timeout) AS acquired");
            if ($stmt !== false) {
                $stmt->execute(['name' => $name, 'timeout' => $timeout]);
                $row = $stmt->fetch();
                return is_array($row) && !empty($row['acquired']);
            }
            return true;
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
            if ($stmt !== false) {
                $stmt->execute(['name' => $name]);
                $row = $stmt->fetch();
                return is_array($row) && !empty($row['released']);
            }
            return true;
        } catch (\Throwable) {
            return true;
        }
    }
}
