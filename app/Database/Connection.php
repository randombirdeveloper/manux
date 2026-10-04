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

    public static function setSharedInstance(?Connection $instance): void { self::$sharedInstance = $instance; }
    public static function getSharedInstance(): ?Connection { return self::$sharedInstance; }
    public function getConfig(): array { return $this->config; }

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
                if (self::$sharedInstance !== null && self::$sharedInstance !== $this) {
                    $this->config = self::$sharedInstance->getConfig();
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

    public function isMariaDb(): bool { return in_array(strtolower($this->getDriver()), ['mariadb', 'mysql'], true) || $this->getPdoDriver() === 'mysql'; }
    public function isMySql(): bool { return $this->isMariaDb(); }
    public function isSqlite(): bool { return in_array(strtolower($this->getDriver()), ['sqlite', 'memory'], true) || $this->getPdoDriver() === 'sqlite'; }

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

    private array $sqliteLockHandles = [];
    private array $mariadbActiveLocks = [];

    public function __destruct()
    {
        $this->releaseAllLocks();
    }

    public function releaseAllLocks(): void
    {
        foreach (array_keys($this->sqliteLockHandles) as $name) {
            $this->releaseLock((string)$name);
        }
        foreach (array_keys($this->mariadbActiveLocks) as $name) {
            $this->releaseLock((string)$name);
        }
    }

    public function acquireLock(string $name = 'migration_lock', int $timeout = 10): bool
    {
        $dbName = (string)($this->config['database'] ?? '');
        $scopedKey = $dbName !== '' ? $dbName . '_' . $name : $name;

        if ($this->isSqlite()) {
            if (isset($this->sqliteLockHandles[$name])) {
                return true;
            }
            if ($dbName === ':memory:') {
                $this->sqliteLockHandles[$name] = true;
                return true;
            }
            $lockPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'forumm_lock_' . md5($scopedKey) . '.lock';
            $handle = @fopen($lockPath, 'c+');
            if ($handle === false) {
                return false;
            }

            $endTime = microtime(true) + max(1, $timeout);
            while (microtime(true) < $endTime) {
                if (@flock($handle, LOCK_EX | LOCK_NB)) {
                    $this->sqliteLockHandles[$name] = $handle;
                    return true;
                }
                usleep(50000);
            }

            @fclose($handle);
            return false;
        }

        try {
            $lockName = substr(md5($scopedKey), 0, 64);
            $stmt = $this->getPdo()->prepare("SELECT GET_LOCK(:name, :timeout) AS acquired");
            if ($stmt !== false) {
                $stmt->execute(['name' => $lockName, 'timeout' => $timeout]);
                $row = $stmt->fetch();
                $acquired = is_array($row) && (int)($row['acquired'] ?? 0) === 1;
                if ($acquired) {
                    $this->mariadbActiveLocks[$name] = $lockName;
                }
                return $acquired;
            }
            return false;
        } catch (\Throwable) {
            return false;
        }
    }

    public function releaseLock(string $name = 'migration_lock'): bool
    {
        if ($this->isSqlite()) {
            if (isset($this->sqliteLockHandles[$name])) {
                $handle = $this->sqliteLockHandles[$name];
                if (is_resource($handle)) {
                    @flock($handle, LOCK_UN);
                    @fclose($handle);
                }
                unset($this->sqliteLockHandles[$name]);
                return true;
            }
            return true;
        }

        try {
            $dbName = (string)($this->config['database'] ?? '');
            $scopedKey = $dbName !== '' ? $dbName . '_' . $name : $name;
            $lockName = $this->mariadbActiveLocks[$name] ?? substr(md5($scopedKey), 0, 64);
            unset($this->mariadbActiveLocks[$name]);
            $stmt = $this->getPdo()->prepare("SELECT RELEASE_LOCK(:name) AS released");
            if ($stmt !== false) {
                $stmt->execute(['name' => $lockName]);
                $row = $stmt->fetch();
                return is_array($row) && (int)($row['released'] ?? 0) === 1;
            }
            return false;
        } catch (\Throwable) {
            return false;
        }
    }
}
