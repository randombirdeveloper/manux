<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

abstract class Migration
{
    abstract public function up(object $pdo): void;
    abstract public function down(object $pdo): void;

    final protected function schema(object $pdo): \App\Database\Schema\Schema
    {
        return new \App\Database\Schema\Schema($pdo);
    }

    final protected function createTable(object $pdo, string $table, callable $callback): void
    {
        $this->schema($pdo)->create($table, $callback);
    }

    final protected function dropTable(object $pdo, string $table): void
    {
        $this->schema($pdo)->drop($table);
    }

    final protected function dropTableIfExists(object $pdo, string $table): void
    {
        $this->schema($pdo)->dropIfExists($table);
    }

    final protected function driver(object $pdo): string
    {
        return method_exists($pdo, 'getAttribute')
            ? (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)
            : 'sqlite';
    }

    final protected function hasTable(object $pdo, string $table): bool
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->assertIdentifier($table);

        if ($this->driver($pdo) === 'sqlite') {
            $statement = $pdo->prepare("SELECT name FROM sqlite_master WHERE type = 'table' AND name = :table");
            if ($statement !== false) {
                $statement->execute(['table' => $table]);
                return $statement->fetchColumn() !== false;
            }
            return false;
        }

        $statement = $pdo->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table');
        if ($statement !== false) {
            $statement->execute(['table' => $table]);
            return $statement->fetchColumn() !== false;
        }
        return false;
    }

    final protected function hasColumn(object $pdo, string $table, string $column): bool
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->assertIdentifier($table);
        $this->assertIdentifier($column);

        if ($this->driver($pdo) === 'sqlite') {
            $statement = $pdo->query("PRAGMA table_info(\"{$table}\")");
            $rows = $statement === false ? [] : $statement->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                if (($row['name'] ?? null) === $column) {
                    return true;
                }
            }

            return false;
        }

        $statement = $pdo->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column');
        if ($statement !== false) {
            $statement->execute(['table' => $table, 'column' => $column]);
            return $statement->fetchColumn() !== false;
        }
        return false;
    }

    final protected function hasIndex(object $pdo, string $table, string $index): bool
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->assertIdentifier($table);
        $this->assertIdentifier($index);

        if ($this->driver($pdo) === 'sqlite') {
            $statement = $pdo->query("PRAGMA index_list(\"{$table}\")");
            $rows = $statement === false ? [] : $statement->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as $row) {
                if (($row['name'] ?? null) === $index) {
                    return true;
                }
            }

            return false;
        }

        $statement = $pdo->prepare('SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :index');
        if ($statement !== false) {
            $statement->execute(['table' => $table, 'index' => $index]);
            return $statement->fetchColumn() !== false;
        }
        return false;
    }

    final protected function addColumn(object $pdo, string $table, string $column, string $definition): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->assertIdentifier($table);
        $this->assertIdentifier($column);

        if (!$this->hasColumn($pdo, $table, $column)) {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }

    final protected function dropColumn(object $pdo, string $table, string $column): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->assertIdentifier($table);
        $this->assertIdentifier($column);

        if ($this->hasColumn($pdo, $table, $column)) {
            $pdo->exec("ALTER TABLE `{$table}` DROP COLUMN `{$column}`");
        }
    }

    final protected function addIndex(object $pdo, string $table, string $index, array $columns): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->assertIdentifier($table);
        $this->assertIdentifier($index);
        $escapedColumns = [];

        foreach ($columns as $column) {
            $this->assertIdentifier($column);
            $escapedColumns[] = "`{$column}`";
        }

        if (!$this->hasIndex($pdo, $table, $index)) {
            $pdo->exec("CREATE INDEX `{$index}` ON `{$table}` (" . implode(', ', $escapedColumns) . ')');
        }
    }

    final protected function addUniqueIndex(object $pdo, string $table, string $index, array $columns): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->assertIdentifier($table);
        $this->assertIdentifier($index);
        $escapedColumns = [];

        foreach ($columns as $column) {
            $this->assertIdentifier($column);
            $escapedColumns[] = "`{$column}`";
        }

        if (!$this->hasIndex($pdo, $table, $index)) {
            $pdo->exec("CREATE UNIQUE INDEX `{$index}` ON `{$table}` (" . implode(', ', $escapedColumns) . ')');
        }
    }

    final protected function addFullTextIndex(object $pdo, string $table, string $index, array $columns): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->assertIdentifier($table);
        $this->assertIdentifier($index);
        $escapedColumns = [];

        foreach ($columns as $column) {
            $this->assertIdentifier($column);
            $escapedColumns[] = "`{$column}`";
        }

        if ($this->hasIndex($pdo, $table, $index)) {
            return;
        }

        if ($this->driver($pdo) === 'sqlite') {
            $pdo->exec("CREATE INDEX `{$index}` ON `{$table}` (" . implode(', ', $escapedColumns) . ')');
            return;
        }

        $pdo->exec("ALTER TABLE `{$table}` ADD FULLTEXT INDEX `{$index}` (" . implode(', ', $escapedColumns) . ')');
    }

    final protected function dropIndex(object $pdo, string $table, string $index): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->assertIdentifier($table);
        $this->assertIdentifier($index);

        if (!$this->hasIndex($pdo, $table, $index)) {
            return;
        }

        if ($this->driver($pdo) === 'sqlite') {
            $pdo->exec("DROP INDEX `{$index}`");
            return;
        }

        $pdo->exec("DROP INDEX `{$index}` ON `{$table}`");
    }

    private function assertIdentifier(string $identifier): void
    {
        if (preg_match('/^[a-z][a-z0-9_]*$/', $identifier) !== 1) {
            throw new \InvalidArgumentException('database.migration.invalid_identifier');
        }
    }
}
