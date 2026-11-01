<?php

declare(strict_types=1);

namespace App\Database;

use App\Core\Env;
use App\Domain\Enums\DatabaseDriver;
use App\Exceptions\DatabaseConnectionException;
use PDO;

final class PdoConnectionFactory
{
    public static function create(string|DatabaseDriver $driver, array $config): PDO|MemoryPdo
    {
        $resolved = $driver instanceof DatabaseDriver
            ? $driver
            : (DatabaseDriver::tryFromValue($driver) ?? DatabaseDriver::MARIADB);

        if ($resolved->isInMemory()) {
            return new MemoryPdo(':memory:');
        }

        if ($resolved->isFallbackDriver()) {
            return self::createFallbackSqlite($config);
        }

        $driverName = is_string($driver) ? $driver : $resolved->value;
        return self::createPdoMysql($driverName, $config);
    }

    public static function createFallbackMemoryPdo(): PDO
    {
        return self::createFallbackSqlite(['database' => ':memory:']);
    }

    private static function createFallbackSqlite(array $config): PDO
    {
        $path = $config['database'] ?? Env::string('DB_SQLITE_DATABASE', ':memory:');
        $dsn = ($path === ':memory:' || $path === '') ? 'sqlite::memory:' : "sqlite:{$path}";
        if ($path !== ':memory:' && $path !== '') {
            $dir = dirname($path);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
        }
        $pdo = new PDO($dsn, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA busy_timeout = 5000;');
        if ($path !== ':memory:' && $path !== '' && !defined('PHPUNIT_RUNNING')) {
            $pdo->exec('PRAGMA journal_mode = WAL;');
            $pdo->exec('PRAGMA synchronous = NORMAL;');
        }
        return $pdo;
    }

    private static function createPdoMysql(string $driver, array $config): PDO
    {
        $host = $config['host'] ?? Env::string('DB_HOST', '127.0.0.1');
        $port = (int)($config['port'] ?? Env::int('DB_PORT', 3306));
        $database = $config['database'] ?? Env::string('DB_DATABASE', 'manux');
        $username = !empty($config['username']) ? $config['username'] : Env::string('DB_USERNAME', 'forum_user');
        $password = !empty($config['password']) ? $config['password'] : Env::string('DB_PASSWORD', '');

        $persistent = (bool)($config['persistent'] ?? Env::bool('DB_PERSISTENT', false));
        $emulatePrepares = (bool)($config['emulate_prepares'] ?? false);
        $pdoOptions = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => $emulatePrepares,
        ];
        if ($persistent) {
            $pdoOptions[PDO::ATTR_PERSISTENT] = true;
        }

        $primaryHost = ($host === 'mariadb' && !file_exists('/.dockerenv')) ? '127.0.0.1' : $host;
        $dsn = "mysql:host={$primaryHost};port={$port};dbname={$database};charset=utf8mb4";
        try {
            return new PDO($dsn, $username, $password, $pdoOptions);
        } catch (\Throwable $ex) {
            if ($host === 'mariadb') {
                $secondaryHost = $primaryHost === '127.0.0.1' ? 'mariadb' : '127.0.0.1';
                try {
                    $fallbackDsn = "mysql:host={$secondaryHost};port={$port};dbname={$database};charset=utf8mb4";
                    return new PDO($fallbackDsn, $username, $password, $pdoOptions);
                } catch (\Throwable $fallbackEx) {
                    $ex = $fallbackEx;
                }
            }

            throw new DatabaseConnectionException(
                "Database Connection Failed! Unable to connect to {$driver} database '{$database}' on host '{$host}:{$port}'. Error: [" . $ex->getMessage() . "]",
                (int)$ex->getCode(),
                $ex
            );
        }
    }
}
