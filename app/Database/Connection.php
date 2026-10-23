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
            throw new ConfigurationException('Automatic SQLite fallback via DB_FALLBACK_SQLITE has been removed. MariaDB/MySQL is the primary database. Explicitly set DB_CONNECTION=sqlite and DB_SQLITE_DATABASE if SQLite is required.');
        }

        if ($config instanceof PDO || $config instanceof MemoryPdo) {
            $this->pdo = $config;
            $this->config = ['driver' => 'memory'];
        } else {
            if (empty($config)) {
                if (self::$sharedInstance !== null && self::$sharedInstance !== $this) {
                    $this->config = self::$sharedInstance->getConfig();
                    $this->pdo = self::$sharedInstance->pdo;
                    $this->statementCacheLimit = (int)($this->config['statement_cache_size'] ?? 50);
                    return;
                }
                $resolved = \App\Database\Config\DatabaseConfigResolver::resolve();
                $defaultDriver = (string)($resolved['default'] ?? 'mariadb');
                $this->config = $resolved['connections'][$defaultDriver] ?? ($resolved['connections']['mariadb'] ?? ['driver' => $defaultDriver]);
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
        return in_array(strtolower($this->getDriver()), ['mariadb', 'mysql'], true) || $this->getPdoDriver() === 'mysql';
    }
    public function isMySql(): bool
    {
        return $this->isMariaDb();
    }
    public function isSqlite(): bool
    {
        return in_array(strtolower($this->getDriver()), ['sqlite', 'memory'], true) || $this->getPdoDriver() === 'sqlite';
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

    private ?ConnectionLockManager $lockManager = null;

    public function __destruct()
    {
        $this->releaseAllLocks();
    }

    private function getLockManager(): ConnectionLockManager
    {
        if ($this->lockManager === null) {
            $this->lockManager = new ConnectionLockManager($this);
        }
        return $this->lockManager;
    }

    public function releaseAllLocks(): void
    {
        $this->lockManager?->releaseAllLocks();
    }

    public function acquireLock(string $name = 'migration_lock', int $timeout = 10): bool
    {
        return $this->getLockManager()->acquireLock($name, $timeout);
    }

    public function releaseLock(string $name = 'migration_lock'): bool
    {
        return $this->getLockManager()->releaseLock($name);
    }
}
