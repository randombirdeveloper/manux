<?php

declare(strict_types=1);

namespace App\Database;

final class ConnectionLockManager
{
    private array $sqliteLockHandles = [];
    private array $mariadbActiveLocks = [];

    public function __construct(
        private readonly Connection $connection
    ) {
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
        $config = $this->connection->getConfig();
        $dbName = (string)($config['database'] ?? '');
        $scopedKey = $dbName !== '' ? $dbName . '_' . $name : $name;

        if ($this->connection->isSqlite()) {
            if (isset($this->sqliteLockHandles[$name])) {
                return true;
            }
            if ($dbName === ':memory:' || empty($dbName)) {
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
            $stmt = $this->connection->getPdo()->prepare("SELECT GET_LOCK(:name, :timeout) AS acquired");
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
        if ($this->connection->isSqlite()) {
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
            $config = $this->connection->getConfig();
            $dbName = (string)($config['database'] ?? '');
            $scopedKey = $dbName !== '' ? $dbName . '_' . $name : $name;
            $lockName = $this->mariadbActiveLocks[$name] ?? substr(md5($scopedKey), 0, 64);
            unset($this->mariadbActiveLocks[$name]);
            $stmt = $this->connection->getPdo()->prepare("SELECT RELEASE_LOCK(:name) AS released");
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
