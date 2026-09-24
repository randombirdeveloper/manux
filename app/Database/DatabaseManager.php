<?php

declare(strict_types=1);

namespace App\Database;

use App\Database\Config\DatabaseConfigResolver;
use App\Database\Dialects\DialectFactory;
use App\Database\Dialects\DialectInterface;
use PDO;

class DatabaseManager implements DatabaseManagerInterface
{
    private array $config;
    private array $connections = [];

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? DatabaseConfigResolver::resolve();
    }

    public function connection(?string $name = null): Connection
    {
        $connectionName = $name ?? (string)($this->config['default'] ?? 'mariadb');

        if (isset($this->connections[$connectionName])) {
            return $this->connections[$connectionName];
        }

        $connConfig = $this->config['connections'][$connectionName] ?? [
            'driver' => $connectionName,
        ];

        $connection = new Connection($connConfig);
        $this->connections[$connectionName] = $connection;

        return $connection;
    }

    public function pdo(?string $name = null): PDO|MemoryPdo
    {
        return $this->connection($name)->getPdo();
    }

    public function getPdo(?string $name = null): PDO|MemoryPdo
    {
        return $this->pdo($name);
    }

    public function dialect(?string $name = null): DialectInterface
    {
        $driver = $this->connection($name)->getDriver();
        return DialectFactory::create($driver);
    }

    public function getDialect(?string $name = null): DialectInterface
    {
        return $this->dialect($name);
    }

    public function transaction(callable $callback, ?string $name = null): mixed
    {
        return $this->connection($name)->transactional($callback);
    }

    public function ping(?string $name = null): bool
    {
        return $this->connection($name)->ping();
    }

    public function reconnect(?string $name = null): Connection
    {
        $this->disconnect($name);
        return $this->connection($name);
    }

    public function disconnect(?string $name = null): void
    {
        $connectionName = $name ?? (string)($this->config['default'] ?? 'mariadb');
        unset($this->connections[$connectionName]);
    }
}
