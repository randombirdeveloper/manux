<?php

declare(strict_types=1);

namespace App\Database\Config;

use App\Core\Env;
use App\Core\Path;
use App\Exceptions\ConfigurationException;
use PDO;

final class DatabaseConfigResolver
{
    public static function resolve(?array $customConfig = null): array
    {
        if (Env::bool('DB_FALLBACK_SQLITE', false) || (isset($_ENV['DB_FALLBACK_SQLITE']) && strtolower((string)$_ENV['DB_FALLBACK_SQLITE']) === 'true')) {
            throw new ConfigurationException(
                'Automatic SQLite fallback via DB_FALLBACK_SQLITE has been removed. ' .
                'MariaDB/MySQL is the primary database. Explicitly set DB_CONNECTION=sqlite and DB_SQLITE_DATABASE if SQLite is required.'
            );
        }

        self::validateDriverAgreement();

        if ($customConfig !== null && $customConfig !== []) {
            return $customConfig;
        }

        $defaultDriver = self::resolveDefaultDriver();
        $cacheSize = Env::int('DB_STATEMENT_CACHE_SIZE', 50);

        return [
            'default' => $defaultDriver,
            'fetch_mode' => PDO::FETCH_ASSOC,
            'statement_cache_size' => $cacheSize,
            'connections' => [
                'mariadb' => self::buildMariaDbConfig($cacheSize),
                'mysql' => self::buildMariaDbConfig($cacheSize),
                'sqlite' => self::buildSqliteConfig($cacheSize),
            ],
        ];
    }

    public static function resolveDefaultDriver(): string
    {
        $driver = Env::string('DB_DRIVER', '');
        if ($driver !== '') {
            $norm = strtolower(trim($driver));
            return $norm === 'mysql' ? 'mariadb' : $norm;
        }

        $conn = Env::string('DB_CONNECTION', '');
        if ($conn !== '') {
            $norm = strtolower(trim($conn));
            return $norm === 'mysql' ? 'mariadb' : $norm;
        }

        return 'mariadb';
    }

    public static function validateDriverAgreement(): void
    {
        $conn = Env::string('DB_CONNECTION', '');
        $driver = Env::string('DB_DRIVER', '');

        if ($conn === '' || $driver === '') {
            return;
        }

        $normalizedConn = self::normalizeDriverFamily($conn);
        $normalizedDriver = self::normalizeDriverFamily($driver);

        if ($normalizedConn !== $normalizedDriver) {
            throw new ConfigurationException('errors.database_driver_mismatch');
        }
    }

    public static function normalizeDriverFamily(string $driver): string
    {
        $d = strtolower(trim($driver));
        if ($d === 'mysql' || $d === 'mariadb') {
            return 'mysql';
        }
        if ($d === 'sqlite' || $d === 'memory') {
            return 'sqlite';
        }
        return $d;
    }

    private static function buildMariaDbConfig(int $cacheSize): array
    {
        $host = Env::string('DB_HOST', '127.0.0.1');
        $port = Env::int('DB_PORT', 3306);
        $database = Env::string('DB_DATABASE', 'manux');
        $username = Env::string('DB_USERNAME', 'forum_user');
        $password = Env::string('DB_PASSWORD', '');

        return [
            'driver' => 'mariadb',
            'host' => $host,
            'port' => $port,
            'database' => $database,
            'username' => $username,
            'password' => $password,
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'persistent' => Env::bool('DB_PERSISTENT', false),
            'emulate_prepares' => false,
            'statement_cache_size' => $cacheSize,
            'read' => [
                'host' => Env::string('DB_READ_HOST', $host),
                'port' => Env::int('DB_READ_PORT', $port),
                'username' => Env::string('DB_READ_USERNAME', $username),
                'password' => Env::string('DB_READ_PASSWORD', $password),
            ],
            'write' => [
                'host' => Env::string('DB_WRITE_HOST', $host),
                'port' => Env::int('DB_WRITE_PORT', $port),
                'username' => Env::string('DB_WRITE_USERNAME', $username),
                'password' => Env::string('DB_WRITE_PASSWORD', $password),
            ],
        ];
    }

    private static function buildSqliteConfig(int $cacheSize): array
    {
        return [
            'driver' => 'sqlite',
            'database' => Env::string('DB_SQLITE_DATABASE', Path::storage('database.sqlite')),
            'prefix' => '',
            'statement_cache_size' => $cacheSize,
        ];
    }
}
