<?php

declare(strict_types=1);

namespace App\Database;

use App\Database\Dialects\DialectFactory;
use PDO;

final class MigrationDatabase
{
    public function __construct(private readonly PDO|MemoryPdo $database)
    {
    }

    public function getAttribute(int $attribute): mixed
    {
        return $this->database->getAttribute($attribute);
    }

    public function exec(string $statement): int|false
    {
        return DialectFactory::fromPdo($this->database)->executeMigrationStatement($this->database, $statement);
    }

    public function prepare(string $query, array $options = []): \PDOStatement|MemoryPdoStatement|false
    {
        $normalized = DialectFactory::fromPdo($this->database)->normalizeMigrationQuery($query);

        return $this->database->prepare($normalized, $options);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): \PDOStatement|MemoryPdoStatement|false
    {
        return $fetchMode === null
            ? $this->database->query($query)
            : $this->database->query($query, $fetchMode, ...$fetchModeArgs);
    }

    public function lastInsertId(?string $name = null): string|false
    {
        return $this->database->lastInsertId($name);
    }

    public function hasTable(string $tableName): bool
    {
        return DialectFactory::fromPdo($this->database)->hasTable($this->database, $tableName);
    }

    public function getPdo(): PDO|MemoryPdo
    {
        return $this->database;
    }
}
