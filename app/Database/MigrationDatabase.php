<?php

declare(strict_types=1);

namespace App\Database;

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
        $driver = (string)$this->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver !== 'sqlite' && preg_match('/^DROP INDEX IF EXISTS ([a-z][a-z0-9_]*)$/i', trim($statement), $matches) === 1) {
            $index = $matches[1];
            $lookup = $this->database->prepare('SELECT TABLE_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND INDEX_NAME = :index LIMIT 1');
            if ($lookup !== false) {
                $lookup->execute(['index' => $index]);
                $table = $lookup->fetchColumn();
            } else {
                $table = false;
            }
            if (!is_string($table) || $table === '') {
                return 0;
            }

            if (preg_match('/^[a-z][a-z0-9_]*$/i', $table) !== 1) {
                throw new \InvalidArgumentException(__('errors.invalid_schema_identifier'));
            }

            return $this->database->exec("DROP INDEX `{$index}` ON `{$table}`");
        }

        return $this->database->exec($statement);
    }

    public function prepare(string $query, array $options = []): \PDOStatement|MemoryPdoStatement|false
    {
        return $this->database->prepare($query, $options);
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
}
