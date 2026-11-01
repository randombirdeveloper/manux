<?php

declare(strict_types=1);

namespace App\Database;

use App\Database\Dialects\DialectFactory;
use App\Database\Dialects\DialectInterface;
use App\Database\Schema\Schema;
use PDO;

abstract class Migration
{
    abstract public function up(object $pdo): void;
    abstract public function down(object $pdo): void;

    final protected function schema(object $pdo): Schema
    {
        return new Schema($pdo);
    }

    final protected function dialect(object $pdo): DialectInterface
    {
        return DialectFactory::fromPdo($pdo);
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
        return $this->dialect($pdo)->getDriverName();
    }

    final protected function hasTable(object $pdo, string $table): bool
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->assertIdentifier($table);

        return $this->dialect($pdo)->hasTable($pdo, $table);
    }

    final protected function hasColumn(object $pdo, string $table, string $column): bool
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->assertIdentifier($table);
        $this->assertIdentifier($column);

        return $this->dialect($pdo)->hasColumn($pdo, $table, $column);
    }

    final protected function hasIndex(object $pdo, string $table, string $index): bool
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->assertIdentifier($table);
        $this->assertIdentifier($index);

        return $this->dialect($pdo)->hasIndex($pdo, $table, $index);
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

        $this->dialect($pdo)->addFullTextIndex($pdo, $table, $index, $escapedColumns);
    }

    final protected function dropIndex(object $pdo, string $table, string $index): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $this->assertIdentifier($table);
        $this->assertIdentifier($index);

        if (!$this->hasIndex($pdo, $table, $index)) {
            return;
        }

        $this->dialect($pdo)->dropIndex($pdo, $table, $index);
    }

    private function assertIdentifier(string $identifier): void
    {
        if (preg_match('/^[a-z][a-z0-9_]*$/', $identifier) !== 1) {
            throw new \InvalidArgumentException('database.migration.invalid_identifier');
        }
    }
}
