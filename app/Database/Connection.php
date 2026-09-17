<?php

declare(strict_types=1);

namespace App\Database;

use App\Core\Env;
use App\Exceptions\ConfigurationException;
use App\Exceptions\DatabaseConnectionException;
use PDO;
use Throwable;

class Connection
{
    private static ?Connection $sharedInstance = null;
    private mixed $pdo = null;
    private mixed $readPdo = null;
    private array $config;
    private array $statementCache = [];
    private int $statementCacheLimit = 50;

    public static function setSharedInstance(?Connection $instance): void
    {
        self::$sharedInstance = $instance;
    }

    public static function getSharedInstance(): ?Connection
    {
        return self::$sharedInstance;
    }

    public function getConfig(): array
    {
        return $this->config;
    }

    public function __construct(array|MemoryPdo|PDO $config = [])
    {
        if (Env::bool('DB_FALLBACK_SQLITE', false) || (isset($_ENV['DB_FALLBACK_SQLITE']) && strtolower((string)$_ENV['DB_FALLBACK_SQLITE']) === 'true')) {
            throw new ConfigurationException(
                'Automatic SQLite fallback via DB_FALLBACK_SQLITE has been removed. ' .
                'MariaDB/MySQL is the primary database. Explicitly set DB_CONNECTION=sqlite and DB_SQLITE_DATABASE if SQLite is required.'
            );
        }

        if ($config instanceof PDO || $config instanceof MemoryPdo) {
            $this->pdo = $config;
            $this->config = ['driver' => 'memory'];
        } else {
            if (empty($config)) {
                if (self::$sharedInstance !== null) {
                    $this->pdo = self::$sharedInstance->getPdo();
                    $this->config = self::$sharedInstance->getConfig();
                    $this->statementCacheLimit = (int)($this->config['statement_cache_size'] ?? 50);
                    return;
                }
                $driver = Env::string('DB_CONNECTION', 'mariadb');
                if ($driver === 'sqlite') {
                    $this->config = [
                        'driver'   => 'sqlite',
                        'database' => Env::string('DB_SQLITE_DATABASE', \App\Core\Path::storage('database.sqlite')),
                    ];
                } else {
                    $this->config = [
                        'driver'   => $driver,
                        'host'     => Env::string('DB_HOST', '127.0.0.1'),
                        'port'     => Env::int('DB_PORT', 3306),
                        'database' => Env::string('DB_DATABASE', 'manux'),
                        'username' => Env::string('DB_USERNAME', 'forum_user'),
                        'password' => Env::string('DB_PASSWORD', ''),
                    ];
                }
            } else {
                $this->config = $config;
            }
        }

        $this->statementCacheLimit = (int)($this->config['statement_cache_size'] ?? Env::int('DB_STATEMENT_CACHE_SIZE', 50));
    }

    public function getDriver(): string
    {
        return (string)($this->config['driver'] ?? Env::string('DB_CONNECTION', 'mariadb'));
    }

    public function getPdoDriver(): string
    {
        $pdo = $this->getPdo();
        if ($pdo instanceof PDO) {
            return (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        }
        return 'memory';
    }

    public function isMariaDb(): bool
    {
        return strtolower($this->getDriver()) === 'mariadb';
    }

    public function isMySql(): bool
    {
        $driver = strtolower($this->getDriver());
        return $driver === 'mysql' || $driver === 'mariadb';
    }

    public function isSqlite(): bool
    {
        return strtolower($this->getDriver()) === 'sqlite';
    }

    public function ping(): bool
    {
        try {
            $pdo = $this->getPdo();
            if ($pdo instanceof PDO) {
                return $pdo->query('SELECT 1') !== false;
            }
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function forRead(): PDO|MemoryPdo
    {
        if (isset($this->config['read']) && is_array($this->config['read']) && !empty($this->config['read'])) {
            if ($this->readPdo === null) {
                $readConfig = array_merge($this->config, $this->config['read']);
                unset($readConfig['read'], $readConfig['write']);
                $readConnection = new self($readConfig);
                $this->readPdo = $readConnection->getPdo();
            }
            return $this->readPdo;
        }

        return $this->getPdo();
    }

    public function forWrite(): PDO|MemoryPdo
    {
        return $this->getPdo();
    }

    public function prepareCached(string $sql, array $options = []): \PDOStatement|MemoryPdoStatement|false
    {
        $pdo = $this->getPdo();
        if (!$pdo instanceof PDO) {
            return $pdo->prepare($sql);
        }

        $cacheKey = md5($sql . serialize($options));
        if (isset($this->statementCache[$cacheKey])) {
            return $this->statementCache[$cacheKey];
        }

        $stmt = $pdo->prepare($sql, $options);
        if ($stmt !== false) {
            if (count($this->statementCache) >= $this->statementCacheLimit) {
                array_shift($this->statementCache);
            }
            $this->statementCache[$cacheKey] = $stmt;
        }

        return $stmt;
    }

    public function clearStatementCache(): void
    {
        $this->statementCache = [];
    }

    public function getStatementCacheSize(): int
    {
        return count($this->statementCache);
    }

    public function getPdo(): PDO|MemoryPdo
    {
        if ($this->pdo === null) {
            $this->pdo = PdoConnectionFactory::create($this->getDriver(), $this->config);
        }

        if ($this->pdo instanceof PDO && QueryProfiler::getInstance()->isEnabled()) {
            QueryProfiler::getInstance()->attach($this->pdo);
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
        if ($this->isSqlite()) {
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
        if ($this->isSqlite()) {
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
