<?php

declare(strict_types=1);

namespace App\Database\Dialects;

use DateTimeInterface;

final class SqliteDialect implements DialectInterface
{
    public function getDriverName(): string
    {
        return 'sqlite';
    }

    public function escapeIdentifier(string $identifier): string
    {
        return '"' . str_replace('"', '""', $identifier) . '"';
    }

    public function formatBoolean(bool $value): string
    {
        return $value ? '1' : '0';
    }

    public function formatDateTime(DateTimeInterface|string $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        return (string)$value;
    }

    public function upsertSql(string $table, array $columns, array $uniqueKeys, array $updateColumns): string
    {
        $escapedTable = $this->escapeIdentifier($table);
        $escapedColumns = implode(', ', array_map([$this, 'escapeIdentifier'], $columns));
        $placeholders = implode(', ', array_map(static fn (string $c): string => ':' . $c, $columns));
        $escapedKeys = implode(', ', array_map([$this, 'escapeIdentifier'], $uniqueKeys));

        $updateClauses = [];
        foreach ($updateColumns as $col) {
            $escaped = $this->escapeIdentifier($col);
            $updateClauses[] = "{$escaped} = EXCLUDED.{$escaped}";
        }
        $updates = implode(', ', $updateClauses);

        return "INSERT INTO {$escapedTable} ({$escapedColumns}) VALUES ({$placeholders}) ON CONFLICT ({$escapedKeys}) DO UPDATE SET {$updates}";
    }

    public function paginationSql(string $query, int $limit, int $offset): string
    {
        return rtrim($query, '; ') . " LIMIT {$limit} OFFSET {$offset}";
    }

    public function fullTextSearchSql(string $column, string $term): string
    {
        return $this->escapeIdentifier($column) . ' LIKE :' . ltrim($term, ':');
    }

    public function randomOrderSql(): string
    {
        return 'RANDOM()';
    }

    public function supportsNamedLocks(): bool
    {
        return false;
    }

    public function acquireNamedLockSql(string $lockName, int $timeoutSeconds): string
    {
        return '';
    }

    public function releaseNamedLockSql(string $lockName): string
    {
        return '';
    }

    public function insertIgnoreSql(string $table, array $columns): string
    {
        $escapedTable = $this->escapeIdentifier($table);
        $escapedColumns = implode(', ', array_map([$this, 'escapeIdentifier'], $columns));
        $placeholders = implode(', ', array_map(static fn (string $c): string => ':' . $c, $columns));

        return "INSERT OR IGNORE INTO {$escapedTable} ({$escapedColumns}) VALUES ({$placeholders})";
    }

    public function forUpdateSql(): string
    {
        return '';
    }

    public function supportsForUpdate(): bool
    {
        return false;
    }

    public function supportsFullText(): bool
    {
        return false;
    }

    public function enableForeignKeysSql(): string
    {
        return 'PRAGMA foreign_keys = ON';
    }

    public function disableForeignKeysSql(): string
    {
        return 'PRAGMA foreign_keys = OFF';
    }

    public function getTableColumnsSql(string $table): string
    {
        return "PRAGMA table_info({$this->escapeIdentifier($table)})";
    }

    public function getIndexesSql(string $table): string
    {
        return "PRAGMA index_list({$this->escapeIdentifier($table)})";
    }

    public function hasTableSql(string $table): string
    {
        return "SELECT 1 FROM sqlite_master WHERE type='table' AND name = :table_name";
    }

    public function autoIncrementTypeSql(): string
    {
        return 'INTEGER PRIMARY KEY AUTOINCREMENT';
    }
}
