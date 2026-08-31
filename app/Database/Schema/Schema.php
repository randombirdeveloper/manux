<?php

declare(strict_types=1);

namespace App\Database\Schema;

use PDO;

class Schema
{
    private object $pdo;
    private Grammar $grammar;

    public function __construct(object $pdo, ?Grammar $grammar = null)
    {
        $this->pdo = $pdo;
        $this->grammar = $grammar ?? new Grammar();
    }

    public function create(string $table, callable $callback): void
    {
        $blueprint = new Blueprint($table);
        $callback($blueprint);

        $driver = $this->getDriver();
        $sql = $this->grammar->compileCreateTable($blueprint, $driver);
        $this->exec($sql);

        // Standalone index creation for database engines if needed
        foreach ($blueprint->getIndexes() as $name => $columns) {
            $this->createIndex($table, $name, $columns);
        }
    }

    public function drop(string $table): void
    {
        $driver = $this->getDriver();
        $quote = ($driver === 'pgsql') ? '"' : '`';
        $this->exec("DROP TABLE {$quote}{$table}{$quote}");
    }

    public function dropIfExists(string $table): void
    {
        $driver = $this->getDriver();
        $quote = ($driver === 'pgsql') ? '"' : '`';
        $this->exec("DROP TABLE IF EXISTS {$quote}{$table}{$quote}");
    }

    public function table(string $table, callable $callback): void
    {
        $blueprint = new Blueprint($table);
        $callback($blueprint);

        $driver = $this->getDriver();
        $quote = ($driver === 'pgsql') ? '"' : '`';

        foreach ($blueprint->getColumns() as $col) {
            $typeSql = match ($driver) {
                'sqlite' => $this->mapColumnSqlite($col),
                'mysql', 'mariadb' => $this->mapColumnMysql($col),
                default => $this->mapColumnPgsql($col),
            };
            $sql = "ALTER TABLE {$quote}{$table}{$quote} ADD COLUMN `{$col->name}` {$typeSql}";
            try {
                $this->exec($sql);
            } catch (\Throwable) {
                // Column might already exist
            }
        }
    }

    public function getDriver(): string
    {
        if (method_exists($this->pdo, 'getAttribute')) {
            return (string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        }
        return 'sqlite';
    }

    private function exec(string $sql): void
    {
        if (method_exists($this->pdo, 'exec')) {
            $this->pdo->exec($sql);
        }
    }

    private function createIndex(string $table, string $name, array $columns): void
    {
        $driver = $this->getDriver();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            // Mysql already included index inside CREATE TABLE
            return;
        }

        $escapedCols = array_map(fn($c) => "`{$c}`", $columns);
        $sql = "CREATE INDEX IF NOT EXISTS `{$name}` ON `{$table}` (" . implode(', ', $escapedCols) . ")";
        try {
            $this->exec($sql);
        } catch (\Throwable) {
        }
    }

    private function mapColumnSqlite(ColumnDefinition $col): string
    {
        $sql = strtoupper($col->type);
        if (!$col->nullable) {
            $sql .= " NOT NULL";
        }
        if ($col->hasDefault) {
            $sql .= " DEFAULT " . (is_numeric($col->default) ? $col->default : "'{$col->default}'");
        }
        return $sql;
    }

    private function mapColumnMysql(ColumnDefinition $col): string
    {
        $sql = match ($col->type) {
            'integer' => 'INT',
            'biginteger' => 'BIGINT',
            'tinyinteger', 'boolean' => 'TINYINT(1)',
            'string' => 'VARCHAR(' . ($col->length ?? 255) . ')',
            'text' => 'TEXT',
            'datetime' => 'DATETIME',
            default => strtoupper($col->type),
        };
        if (!$col->nullable) {
            $sql .= " NOT NULL";
        }
        if ($col->hasDefault) {
            $sql .= " DEFAULT " . (is_numeric($col->default) ? $col->default : "'{$col->default}'");
        }
        return $sql;
    }

    private function mapColumnPgsql(ColumnDefinition $col): string
    {
        $sql = match ($col->type) {
            'integer' => 'INTEGER',
            'biginteger' => 'BIGINT',
            'tinyinteger', 'boolean' => 'BOOLEAN',
            'string' => 'VARCHAR(' . ($col->length ?? 255) . ')',
            'text' => 'TEXT',
            'datetime' => 'TIMESTAMP',
            default => strtoupper($col->type),
        };
        if (!$col->nullable) {
            $sql .= " NOT NULL";
        }
        if ($col->hasDefault) {
            $sql .= " DEFAULT " . (is_numeric($col->default) ? $col->default : "'{$col->default}'");
        }
        return $sql;
    }
}
