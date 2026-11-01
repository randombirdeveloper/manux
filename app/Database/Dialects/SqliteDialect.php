<?php

declare(strict_types=1);

namespace App\Database\Dialects;

use App\Database\MemoryPdo;
use App\Database\MigrationDatabase;
use App\Database\Query\SqlCompiler;
use App\Domain\Enums\DatabaseDriver;
use DateTimeInterface;
use PDO;

final class SqliteDialect implements DialectInterface
{
    public function getDriver(): DatabaseDriver { return DatabaseDriver::SQLITE; }
    public function getDriverName(): string { return DatabaseDriver::SQLITE->value; }
    public function isFallbackDriver(): bool { return true; }
    public function escapeIdentifier(string $identifier): string { return '"' . str_replace('"', '""', $identifier) . '"'; }
    public function formatBoolean(bool $value): string { return $value ? '1' : '0'; }
    public function formatDateTime(DateTimeInterface|string $value): string { return $value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : (string)$value; }
    public function paginationSql(string $query, int $limit, int $offset): string { return rtrim($query, '; ') . " LIMIT {$limit} OFFSET {$offset}"; }
    public function fullTextSearchSql(string $column, string $term): string { return $this->escapeIdentifier($column) . ' LIKE :' . ltrim($term, ':'); }
    public function randomOrderSql(): string { return 'RANDOM()'; }
    public function supportsNamedLocks(): bool { return false; }
    public function acquireNamedLockSql(string $lockName, int $timeoutSeconds): string { return ''; }
    public function releaseNamedLockSql(string $lockName): string { return ''; }
    public function insertIgnoreVerb(): string { return 'INSERT OR IGNORE'; }
    public function forUpdateSql(): string { return ''; }
    public function lockClauseSql(?string $lockMode): string { return ''; }
    public function supportsForUpdate(): bool { return false; }
    public function supportsFullText(): bool { return false; }
    public function enableForeignKeysSql(): string { return 'PRAGMA foreign_keys = ON'; }
    public function disableForeignKeysSql(): string { return 'PRAGMA foreign_keys = OFF'; }
    public function getTableColumnsSql(string $table): string { return "PRAGMA table_info({$this->escapeIdentifier($table)})"; }
    public function getIndexesSql(string $table): string { return "PRAGMA index_list({$this->escapeIdentifier($table)})"; }
    public function hasTableSql(string $table): string { return "SELECT 1 FROM sqlite_master WHERE type='table' AND name = :table_name"; }
    public function autoIncrementTypeSql(): string { return 'INTEGER PRIMARY KEY AUTOINCREMENT'; }
    public function autoIncrementPrimaryKeySql(): string { return 'INTEGER PRIMARY KEY AUTOINCREMENT'; }
    public function tableOptionsSql(): string { return ''; }
    public function normalizeMigrationQuery(string $query): string { return $query; }
    public function executeMigrationStatement(object $pdo, string $statement): int|false { assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase); return $pdo->exec($statement); }
    public function resetAutoIncrement(object $pdo, string $table, int $nextId): void {}

    public function upsertSql(string $table, array $columns, array $uniqueKeys, array $updateColumns): string
    {
        $escapedTable = $this->escapeIdentifier($table);
        $escapedColumns = implode(', ', array_map([$this, 'escapeIdentifier'], $columns));
        $placeholders = implode(', ', array_map(static fn (string $c): string => ':' . $c, $columns));
        $escapedKeys = implode(', ', array_map([$this, 'escapeIdentifier'], $uniqueKeys));
        $updateClauses = array_map(function (string $col): string {
            $escaped = $this->escapeIdentifier($col);
            return "{$escaped} = EXCLUDED.{$escaped}";
        }, $updateColumns);

        return "INSERT INTO {$escapedTable} ({$escapedColumns}) VALUES ({$placeholders}) ON CONFLICT ({$escapedKeys}) DO UPDATE SET " . implode(', ', $updateClauses);
    }

    public function compileUpsertMutationSql(string $escapedTable, array $escapedColumns, array $placeholders, array $uniqueKeys, array $updateColumns): string
    {
        $colsList = implode(', ', $escapedColumns);
        $placesList = implode(', ', $placeholders);
        $escapedKeys = implode(', ', array_map(static fn ($k): string => SqlCompiler::escapeIdentifier((string)$k), $uniqueKeys));
        if (!empty($updateColumns)) {
            $setParts = array_map(static fn ($c): string => SqlCompiler::escapeIdentifier((string)$c) . ' = excluded.' . SqlCompiler::escapeIdentifier((string)$c), $updateColumns);
            return "INSERT INTO {$escapedTable} ({$colsList}) VALUES ({$placesList}) ON CONFLICT({$escapedKeys}) DO UPDATE SET " . implode(', ', $setParts);
        }

        return "INSERT INTO {$escapedTable} ({$colsList}) VALUES ({$placesList}) ON CONFLICT({$escapedKeys}) DO NOTHING";
    }

    public function insertIgnoreSql(string $table, array $columns): string
    {
        $escapedTable = $this->escapeIdentifier($table);
        $escapedColumns = implode(', ', array_map([$this, 'escapeIdentifier'], $columns));
        $placeholders = implode(', ', array_map(static fn (string $c): string => ':' . $c, $columns));

        return "INSERT OR IGNORE INTO {$escapedTable} ({$escapedColumns}) VALUES ({$placeholders})";
    }

    public function setForeignKeyChecks(object $pdo, bool $enabled): void
    {
        if (method_exists($pdo, 'exec')) {
            $pdo->exec($enabled ? $this->enableForeignKeysSql() : $this->disableForeignKeysSql());
        }
    }

    public function compileCreateMigrationsTableSql(): string
    {
        return 'CREATE TABLE IF NOT EXISTS migrations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            migration VARCHAR(255) NOT NULL,
            batch INT NOT NULL,
            executed_at VARCHAR(19) NOT NULL
        )';
    }

    public function hasTable(object $pdo, string $table): bool
    {
        if ($pdo instanceof MemoryPdo) {
            return $pdo->hasTable($table);
        }
        assert($pdo instanceof PDO || $pdo instanceof MigrationDatabase);
        $statement = $pdo->prepare("SELECT name FROM sqlite_master WHERE type = 'table' AND name = :table");
        if ($statement !== false) {
            $statement->execute(['table' => $table]);
            return $statement->fetchColumn() !== false;
        }
        return false;
    }

    public function hasColumn(object $pdo, string $table, string $column): bool
    {
        foreach ($this->getTableColumns($pdo, $table) as $colName => $meta) {
            if ($colName === $column) {
                return true;
            }
        }
        return false;
    }

    public function hasIndex(object $pdo, string $table, string $index): bool
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $statement = $pdo->query("PRAGMA index_list(\"{$table}\")");
        $rows = $statement === false ? [] : ($statement->fetchAll(PDO::FETCH_ASSOC) ?: []);
        foreach ($rows as $row) {
            if (($row['name'] ?? null) === $index) {
                return true;
            }
        }
        return false;
    }

    public function addFullTextIndex(object $pdo, string $table, string $index, array $escapedColumns): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $pdo->exec("CREATE INDEX `{$index}` ON `{$table}` (" . implode(', ', $escapedColumns) . ')');
    }

    public function dropIndex(object $pdo, string $table, string $index): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $pdo->exec("DROP INDEX `{$index}`");
    }

    public function listTables(object $pdo): array
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name ASC");
        if ($stmt === false) {
            return [];
        }
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return array_values(array_map('strval', is_array($rows) ? $rows : []));
    }

    public function getTableColumns(object $pdo, string $table): array
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $stmt = $pdo->query("PRAGMA table_info(\"{$table}\")");
        if ($stmt === false) {
            return [];
        }
        $cols = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $cols[(string)$r['name']] = [
                'name' => (string)$r['name'],
                'type' => (string)($r['type'] ?? 'text'),
                'nullable' => (int)($r['notnull'] ?? 0) === 0,
                'default' => $r['dflt_value'] ?? null,
                'primary' => (int)($r['pk'] ?? 0) > 0,
            ];
        }
        return $cols;
    }

    public function getTableMetrics(object $pdo): array
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $tables = [];
        foreach ($this->listTables($pdo) as $tbl) {
            $cntStmt = $pdo->query("SELECT COUNT(*) FROM \"{$tbl}\"");
            $tables[] = [
                'name' => $tbl,
                'rows' => $cntStmt !== false ? (int)$cntStmt->fetchColumn() : 0,
                'size_bytes' => 0,
            ];
        }
        return $tables;
    }

    public function getDatabaseSizeBytes(object $pdo, string $fallbackFilePath = ''): int
    {
        if ($fallbackFilePath !== '' && file_exists($fallbackFilePath)) {
            return (int)filesize($fallbackFilePath);
        }
        return 0;
    }

    public function optimizeDatabase(object $pdo): void
    {
        if (method_exists($pdo, 'exec')) {
            $pdo->exec('VACUUM');
            $pdo->exec('ANALYZE');
        }
    }

    public function exportDatabaseSql(object $pdo): string
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo);
        $output = '';
        foreach ($this->listTables($pdo) as $tableName) {
            $stmt = $pdo->prepare("SELECT sql FROM sqlite_master WHERE type='table' AND name = :name");
            $tableSql = '';
            if ($stmt !== false) {
                $stmt->execute([':name' => $tableName]);
                $tableSql = (string)$stmt->fetchColumn();
            }
            if ($tableSql === '') {
                continue;
            }
            $output .= "DROP TABLE IF EXISTS `{$tableName}`;\n{$tableSql};\n\n";
            $rowsStmt = $pdo->query("SELECT * FROM `{$tableName}`");
            if ($rowsStmt) {
                foreach ($rowsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $cols = array_map(static fn ($col): string => '`' . str_replace('`', '``', (string)$col) . '`', array_keys($row));
                    $vals = array_map(static fn ($val): string => $val === null ? 'NULL' : (string)$pdo->quote((string)$val), array_values($row));
                    $output .= "INSERT INTO `{$tableName}` (" . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ");\n";
                }
                $output .= "\n";
            }
        }
        return $output;
    }
}
