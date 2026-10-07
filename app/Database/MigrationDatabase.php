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
        if ($driver !== 'sqlite') {
            $statement = (string)preg_replace('/\bINSERT\s+OR\s+IGNORE\s+INTO\b/i', 'INSERT IGNORE INTO', $statement);
            $statement = (string)preg_replace('/\bINSERT\s+OR\s+REPLACE\s+INTO\b/i', 'REPLACE INTO', $statement);
            $statement = (string)preg_replace('/(\b(?:TEXT|BLOB|JSON)\b[^\n;]*?\bDEFAULT\s+)((?!\()\'[^\']*?\')/i', '$1($2)', $statement);

            if (preg_match('/^CREATE\s+INDEX\s+IF\s+NOT\s+EXISTS\s+([a-z0-9_]+)\s+ON\s+([a-z0-9_]+)\s*\((.+)\)$/i', trim($statement), $matches) === 1) {
                $index = $matches[1];
                $table = $matches[2];
                $columns = $matches[3];

                $lookup = $this->database->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :index');
                if ($lookup !== false) {
                    $lookup->execute(['table' => $table, 'index' => $index]);
                    if ((int)$lookup->fetchColumn() > 0) {
                        return 0;
                    }
                }

                return $this->database->exec("CREATE INDEX `{$index}` ON `{$table}` ({$columns})");
            }

            if (preg_match('/^DROP\s+INDEX\s+IF\s+EXISTS\s+([a-z0-9_]+)(?:\s+ON\s+([a-z0-9_]+))?$/i', trim($statement), $matches) === 1) {
                $index = $matches[1];
                $table = $matches[2] ?? null;
                if (!$table) {
                    $lookup = $this->database->prepare('SELECT TABLE_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND INDEX_NAME = :index LIMIT 1');
                    if ($lookup !== false) {
                        $lookup->execute(['index' => $index]);
                        $table = $lookup->fetchColumn();
                    } else {
                        $table = false;
                    }
                }
                if (!is_string($table) || $table === '') {
                    return 0;
                }

                if (preg_match('/^[a-z][a-z0-9_]*$/i', $table) !== 1) {
                    throw new \InvalidArgumentException(__('errors.invalid_schema_identifier'));
                }

                return $this->database->exec("DROP INDEX `{$index}` ON `{$table}`");
            }
        }

        return $this->database->exec($statement);
    }

    public function prepare(string $query, array $options = []): \PDOStatement|MemoryPdoStatement|false
    {
        $driver = (string)$this->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver !== 'sqlite') {
            $query = (string)preg_replace('/\bINSERT\s+OR\s+IGNORE\s+INTO\b/i', 'INSERT IGNORE INTO', $query);
            $query = (string)preg_replace('/\bINSERT\s+OR\s+REPLACE\s+INTO\b/i', 'REPLACE INTO', $query);
        }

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

    public function hasTable(string $tableName): bool
    {
        $driver = (string)$this->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $stmt = $this->database->prepare("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name = ?");
            $stmt->execute([$tableName]);
            return (int)$stmt->fetchColumn() > 0;
        }

        $stmt = $this->database->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
        $stmt->execute([$tableName]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function getPdo(): PDO|MemoryPdo
    {
        return $this->database;
    }
}
