<?php

declare(strict_types=1);

namespace App\Database\Dialects;

use DateTimeInterface;

final class MariaDbDialect implements DialectInterface
{
    public function getDriverName(): string
    {
        return 'mariadb';
    }

    public function escapeIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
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

        $updateClauses = [];
        foreach ($updateColumns as $col) {
            $escaped = $this->escapeIdentifier($col);
            $updateClauses[] = "{$escaped} = VALUES({$escaped})";
        }
        $updates = implode(', ', $updateClauses);

        return "INSERT INTO {$escapedTable} ({$escapedColumns}) VALUES ({$placeholders}) ON DUPLICATE KEY UPDATE {$updates}";
    }

    public function paginationSql(string $query, int $limit, int $offset): string
    {
        return rtrim($query, '; ') . " LIMIT {$limit} OFFSET {$offset}";
    }

    public function fullTextSearchSql(string $column, string $term): string
    {
        $termKey = ltrim($term, ':');
        return "MATCH({$this->escapeIdentifier($column)}) AGAINST(:{$termKey} IN BOOLEAN MODE)";
    }

    public function randomOrderSql(): string
    {
        return 'RAND()';
    }

    public function supportsNamedLocks(): bool
    {
        return true;
    }

    public function acquireNamedLockSql(string $lockName, int $timeoutSeconds): string
    {
        return 'SELECT GET_LOCK(:name, :timeout) AS acquired';
    }

    public function releaseNamedLockSql(string $lockName): string
    {
        return 'SELECT RELEASE_LOCK(:name) AS released';
    }

    public function insertIgnoreSql(string $table, array $columns): string
    {
        $escapedTable = $this->escapeIdentifier($table);
        $escapedColumns = implode(', ', array_map([$this, 'escapeIdentifier'], $columns));
        $placeholders = implode(', ', array_map(static fn (string $c): string => ':' . $c, $columns));

        return "INSERT IGNORE INTO {$escapedTable} ({$escapedColumns}) VALUES ({$placeholders})";
    }

    public function forUpdateSql(): string
    {
        return 'FOR UPDATE';
    }

    public function supportsForUpdate(): bool
    {
        return true;
    }

    public function supportsFullText(): bool
    {
        return true;
    }

    public function enableForeignKeysSql(): string
    {
        return 'SET FOREIGN_KEY_CHECKS = 1';
    }

    public function disableForeignKeysSql(): string
    {
        return 'SET FOREIGN_KEY_CHECKS = 0';
    }

    public function getTableColumnsSql(string $table): string
    {
        return "SHOW COLUMNS FROM {$this->escapeIdentifier($table)}";
    }

    public function getIndexesSql(string $table): string
    {
        return "SHOW INDEX FROM {$this->escapeIdentifier($table)}";
    }

    public function hasTableSql(string $table): string
    {
        return 'SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :table_name';
    }

    public function autoIncrementTypeSql(): string
    {
        return 'INT AUTO_INCREMENT';
    }
}
