<?php

declare(strict_types=1);

namespace App\Database;

final class ConnectionLockManager
{
    private array $fileLockHandles = [];
    private array $namedActiveLocks = [];

    public function __construct(
        private readonly Connection $connection
    ) {
    }

    public function releaseAllLocks(): void
    {
        foreach (array_keys($this->fileLockHandles) as $name) {
            $this->releaseLock((string)$name);
        }
        foreach (array_keys($this->namedActiveLocks) as $name) {
            $this->releaseLock((string)$name);
        }
    }

    public function acquireLock(string $name = 'migration_lock', int $timeout = 10): bool
    {
        $config = $this->connection->getConfig();
        $dbName = (string)($config['database'] ?? '');
        $scopedKey = $dbName !== '' ? $dbName . '_' . $name : $name;
        $dialect = $this->connection->getDialect();

        if (!$dialect->supportsNamedLocks()) {
            if (isset($this->fileLockHandles[$name])) {
                return true;
            }
            if ($dbName === ':memory:' || empty($dbName)) {
                $this->fileLockHandles[$name] = true;
                return true;
            }
            $lockPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'manux_lock_' . md5($scopedKey) . '.lock';
            $handle = @fopen($lockPath, 'c+');
            if ($handle === false) {
                return false;
            }

            $endTime = microtime(true) + max(1, $timeout);
            while (microtime(true) < $endTime) {
                if (@flock($handle, LOCK_EX | LOCK_NB)) {
                    $this->fileLockHandles[$name] = $handle;
                    return true;
                }
                usleep(50000);
            }

            @fclose($handle);
            return false;
        }

        try {
            $lockName = substr(md5($scopedKey), 0, 64);
            $stmt = $this->connection->getPdo()->prepare($dialect->acquireNamedLockSql($lockName, $timeout));
            if ($stmt !== false) {
                $stmt->execute(['name' => $lockName, 'timeout' => $timeout]);
                $row = $stmt->fetch();
                $acquired = is_array($row) && (int)($row['acquired'] ?? 0) === 1;
                if ($acquired) {
                    $this->namedActiveLocks[$name] = $lockName;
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
        $dialect = $this->connection->getDialect();

        if (!$dialect->supportsNamedLocks()) {
            if (isset($this->fileLockHandles[$name])) {
                $handle = $this->fileLockHandles[$name];
                if (is_resource($handle)) {
                    @flock($handle, LOCK_UN);
                    @fclose($handle);
                }
                unset($this->fileLockHandles[$name]);
                return true;
            }
            return true;
        }

        try {
            $config = $this->connection->getConfig();
            $dbName = (string)($config['database'] ?? '');
            $scopedKey = $dbName !== '' ? $dbName . '_' . $name : $name;
            $lockName = $this->namedActiveLocks[$name] ?? substr(md5($scopedKey), 0, 64);
            unset($this->namedActiveLocks[$name]);
            $stmt = $this->connection->getPdo()->prepare($dialect->releaseNamedLockSql($lockName));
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
