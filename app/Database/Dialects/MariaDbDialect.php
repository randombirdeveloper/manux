<?php

declare(strict_types=1);

namespace App\Database\Dialects;

use App\Database\MemoryPdo;
use App\Database\MigrationDatabase;
use App\Database\Query\SqlCompiler;
use App\Domain\Enums\DatabaseDriver;
use DateTimeInterface;
use InvalidArgumentException;
use PDO;

final class MariaDbDialect implements DialectInterface
{
    public function getDriver(): DatabaseDriver { return DatabaseDriver::MARIADB; }
    public function getDriverName(): string { return DatabaseDriver::MARIADB->value; }
    public function isFallbackDriver(): bool { return false; }
    public function escapeIdentifier(string $identifier): string { return '`' . str_replace('`', '``', $identifier) . '`'; }
    public function formatBoolean(bool $value): string { return $value ? '1' : '0'; }
    public function formatDateTime(DateTimeInterface|string $value): string { return $value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : (string)$value; }
    public function paginationSql(string $query, int $limit, int $offset): string { return rtrim($query, '; ') . " LIMIT {$limit} OFFSET {$offset}"; }
    public function fullTextSearchSql(string $column, string $term): string { return "MATCH({$this->escapeIdentifier($column)}) AGAINST(:" . ltrim($term, ':') . " IN BOOLEAN MODE)"; }
    public function randomOrderSql(): string { return 'RAND()'; }
    public function supportsNamedLocks(): bool { return true; }
    public function acquireNamedLockSql(string $lockName, int $timeoutSeconds): string { return 'SELECT GET_LOCK(:name, :timeout) AS acquired'; }
    public function releaseNamedLockSql(string $lockName): string { return 'SELECT RELEASE_LOCK(:name) AS released'; }
    public function insertIgnoreVerb(): string { return 'INSERT IGNORE'; }
    public function forUpdateSql(): string { return 'FOR UPDATE'; }
    public function supportsForUpdate(): bool { return true; }
    public function supportsFullText(): bool { return true; }
    public function enableForeignKeysSql(): string { return 'SET FOREIGN_KEY_CHECKS = 1'; }
    public function disableForeignKeysSql(): string { return 'SET FOREIGN_KEY_CHECKS = 0'; }
    public function getTableColumnsSql(string $table): string { return "SHOW COLUMNS FROM {$this->escapeIdentifier($table)}"; }
    public function getIndexesSql(string $table): string { return "SHOW INDEX FROM {$this->escapeIdentifier($table)}"; }
    public function hasTableSql(string $table): string { return 'SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :table_name'; }
    public function autoIncrementTypeSql(): string { return 'INT AUTO_INCREMENT'; }
    public function autoIncrementPrimaryKeySql(): string { return 'INT AUTO_INCREMENT PRIMARY KEY'; }
    public function tableOptionsSql(): string { return ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'; }
    public function optimizeDatabase(object $pdo): void {}

    public function upsertSql(string $table, array $columns, array $uniqueKeys, array $updateColumns): string
    {
        $escapedTable = $this->escapeIdentifier($table);
        $escapedColumns = implode(', ', array_map([$this, 'escapeIdentifier'], $columns));
        $placeholders = implode(', ', array_map(static fn (string $c): string => ':' . $c, $columns));
        $updateClauses = array_map(function (string $col): string {
            $escaped = $this->escapeIdentifier($col);
            return "{$escaped} = VALUES({$escaped})";
        }, $updateColumns);

        return "INSERT INTO {$escapedTable} ({$escapedColumns}) VALUES ({$placeholders}) ON DUPLICATE KEY UPDATE " . implode(', ', $updateClauses);
    }

    public function compileUpsertMutationSql(string $escapedTable, array $escapedColumns, array $placeholders, array $uniqueKeys, array $updateColumns): string
    {
        $colsList = implode(', ', $escapedColumns);
        $placesList = implode(', ', $placeholders);
        if (!empty($updateColumns)) {
            $setParts = array_map(static fn ($c): string => SqlCompiler::escapeIdentifier((string)$c) . ' = VALUES(' . SqlCompiler::escapeIdentifier((string)$c) . ')', $updateColumns);
            return "INSERT INTO {$escapedTable} ({$colsList}) VALUES ({$placesList}) ON DUPLICATE KEY UPDATE " . implode(', ', $setParts);
        }

        return "INSERT IGNORE INTO {$escapedTable} ({$colsList}) VALUES ({$placesList})";
    }

    public function insertIgnoreSql(string $table, array $columns): string
    {
        $escapedTable = $this->escapeIdentifier($table);
        $escapedColumns = implode(', ', array_map([$this, 'escapeIdentifier'], $columns));
        $placeholders = implode(', ', array_map(static fn (string $c): string => ':' . $c, $columns));

        return "INSERT IGNORE INTO {$escapedTable} ({$escapedColumns}) VALUES ({$placeholders})";
    }

    public function lockClauseSql(?string $lockMode): string
    {
        if ($lockMode === null) {
            return '';
        }

        return $lockMode === 'shared' ? ' LOCK IN SHARE MODE' : ' FOR UPDATE';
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
            id INT AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL,
            batch INT NOT NULL,
            executed_at VARCHAR(19) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    }

    public function normalizeMigrationQuery(string $query): string
    {
        $normalized = (string)preg_replace('/\bINSERT\s+OR\s+IGNORE\s+INTO\b/i', 'INSERT IGNORE INTO', $query);
        $normalized = (string)preg_replace('/\bINSERT\s+OR\s+REPLACE\s+INTO\b/i', 'REPLACE INTO', $normalized);

        return (string)preg_replace('/(\b(?:TEXT|BLOB|JSON)\b[^\n;]*?\bDEFAULT\s+)((?!\()\'[^\']*?\')/i', '$1($2)', $normalized);
    }

    public function executeMigrationStatement(object $pdo, string $statement): int|false
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $statement = $this->normalizeMigrationQuery($statement);

        if (preg_match('/^CREATE\s+INDEX\s+IF\s+NOT\s+EXISTS\s+([a-z0-9_]+)\s+ON\s+([a-z0-9_]+)\s*\((.+)\)$/i', trim($statement), $matches) === 1) {
            return $this->hasIndex($pdo, $matches[2], $matches[1])
                ? 0
                : $pdo->exec("CREATE INDEX `{$matches[1]}` ON `{$matches[2]}` ({$matches[3]})");
        }

        if (preg_match('/^DROP\s+INDEX\s+IF\s+EXISTS\s+([a-z0-9_]+)(?:\s+ON\s+([a-z0-9_]+))?$/i', trim($statement), $matches) === 1) {
            $index = $matches[1];
            $table = $matches[2] ?? null;
            if (!$table) {
                $lookup = $pdo->prepare('SELECT TABLE_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND INDEX_NAME = :index LIMIT 1');
                if ($lookup !== false) {
                    $lookup->execute(['index' => $index]);
                    $table = $lookup->fetchColumn();
                }
            }
            if (!is_string($table) || $table === '') {
                return 0;
            }
            if (preg_match('/^[a-z][a-z0-9_]*$/i', $table) !== 1) {
                throw new InvalidArgumentException(__('errors.invalid_schema_identifier'));
            }

            return $pdo->exec("DROP INDEX `{$index}` ON `{$table}`");
        }

        return $pdo->exec($statement);
    }

    public function hasTable(object $pdo, string $table): bool
    {
        if ($pdo instanceof MemoryPdo) {
            return $pdo->hasTable($table);
        }
        assert($pdo instanceof PDO || $pdo instanceof MigrationDatabase);
        $statement = $pdo->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table LIMIT 1');
        if ($statement !== false) {
            $statement->execute(['table' => $table]);
            return $statement->fetchColumn() !== false;
        }
        return false;
    }

    public function hasColumn(object $pdo, string $table, string $column): bool
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $statement = $pdo->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column');
        if ($statement !== false) {
            $statement->execute(['table' => $table, 'column' => $column]);
            return $statement->fetchColumn() !== false;
        }
        return false;
    }

    public function hasIndex(object $pdo, string $table, string $index): bool
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $statement = $pdo->prepare('SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND INDEX_NAME = :index');
        if ($statement !== false) {
            $statement->execute(['table' => $table, 'index' => $index]);
            return $statement->fetchColumn() !== false;
        }
        return false;
    }

    public function addFullTextIndex(object $pdo, string $table, string $index, array $escapedColumns): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $pdo->exec("ALTER TABLE `{$table}` ADD FULLTEXT INDEX `{$index}` (" . implode(', ', $escapedColumns) . ')');
    }

    public function dropIndex(object $pdo, string $table, string $index): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $pdo->exec("DROP INDEX `{$index}` ON `{$table}`");
    }

    public function listTables(object $pdo): array
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        if ($stmt === false) {
            return [];
        }
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return array_values(array_map('strval', is_array($rows) ? $rows : []));
    }

    public function getTableColumns(object $pdo, string $table): array
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $stmt = $pdo->query("SHOW FULL COLUMNS FROM `{$table}`");
        if ($stmt === false) {
            return [];
        }
        $cols = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $r) {
            $cols[(string)$r['Field']] = [
                'name' => (string)$r['Field'],
                'type' => (string)$r['Type'],
                'nullable' => strtoupper((string)($r['Null'] ?? 'NO')) === 'YES',
                'default' => $r['Default'] ?? null,
                'primary' => strtoupper((string)($r['Key'] ?? '')) === 'PRI',
                'extra' => (string)($r['Extra'] ?? ''),
            ];
        }
        return $cols;
    }

    public function getTableMetrics(object $pdo): array
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $stmt = $pdo->query('SHOW TABLE STATUS');
        if ($stmt === false) {
            return [];
        }
        $tables = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $name = (string)($row['Name'] ?? '');
            if ($name !== '') {
                $tables[] = [
                    'name' => $name,
                    'rows' => (int)($row['Rows'] ?? 0),
                    'size_bytes' => (int)($row['Data_length'] ?? 0) + (int)($row['Index_length'] ?? 0),
                ];
            }
        }
        return $tables;
    }

    public function getDatabaseSizeBytes(object $pdo, string $fallbackFilePath = ''): int
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $stmt = $pdo->query('SELECT SUM(data_length + index_length) AS size FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()');
        return $stmt !== false ? (int)$stmt->fetchColumn() : 0;
    }

    public function resetAutoIncrement(object $pdo, string $table, int $nextId): void
    {
        if (method_exists($pdo, 'exec')) {
            $pdo->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = {$nextId}");
        }
    }

    public function exportDatabaseSql(object $pdo): string
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo);
        $output = "SET FOREIGN_KEY_CHECKS=0;\n\n";
        foreach ($this->listTables($pdo) as $tableName) {
            $output .= "DROP TABLE IF EXISTS `{$tableName}`;\n";
            $createStmt = $pdo->query("SHOW CREATE TABLE `{$tableName}`");
            if ($createStmt) {
                $createRow = ($createStmt->fetchAll(PDO::FETCH_NUM))[0] ?? null;
                if (isset($createRow[1])) {
                    $output .= "{$createRow[1]};\n\n";
                }
            }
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
        return $output . "SET FOREIGN_KEY_CHECKS=1;\n";
    }
}
