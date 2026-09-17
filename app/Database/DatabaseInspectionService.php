<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use Throwable;

final class DatabaseInspectionService
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function getConnection(): Connection
    {
        return $this->connection;
    }

    public function getPdo(): PDO|MemoryPdo
    {
        return $this->connection->getPdo();
    }

    public function getDriver(): string
    {
        $pdo = $this->getPdo();
        if ($pdo instanceof PDO) {
            try {
                $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
                if ($driver !== '') {
                    return $driver;
                }
            } catch (Throwable $e) {
                error_log('[inspection.service] driver attribute lookup failed: ' . $e->getMessage());
            }
        }
        return $this->connection->getDriver();
    }

    public function isSqlite(): bool
    {
        return $this->getDriver() === 'sqlite';
    }

    public function getTableNames(): array
    {
        $pdo = $this->getPdo();

        if ($this->isSqlite()) {
            $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name ASC");
            if ($stmt === false) {
                return [];
            }
            $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
            return array_values(array_map('strval', is_array($rows) ? $rows : []));
        }

        $stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        if ($stmt === false) {
            return [];
        }
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return array_values(array_map('strval', is_array($rows) ? $rows : []));
    }

    public function hasTable(string $table): bool
    {
        return in_array($table, $this->getTableNames(), true);
    }

    public function hasColumn(string $table, string $column): bool
    {
        if (!$this->hasTable($table)) {
            return false;
        }
        $cols = $this->getTableColumns($table);
        return isset($cols[$column]);
    }

    public function getTableColumns(string $table): array
    {
        $this->assertIdentifier($table);
        $pdo = $this->getPdo();

        if ($this->isSqlite()) {
            $stmt = $pdo->query("PRAGMA table_info(\"{$table}\")");
            if ($stmt === false) {
                return [];
            }
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $cols = [];
            foreach ($rows as $r) {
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

        $stmt = $pdo->query("SHOW FULL COLUMNS FROM `{$table}`");
        if ($stmt === false) {
            return [];
        }
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $cols = [];
        foreach ($rows as $r) {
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

    public function getTableMetrics(): array
    {
        $pdo = $this->getPdo();
        $driver = $this->connection->getDriver();
        $tables = [];

        try {
            if ($driver === 'sqlite' || $this->connection->isSqlite()) {
                $tblNames = $this->getTableNames();
                foreach ($tblNames as $tbl) {
                    $cntStmt = $pdo->query("SELECT COUNT(*) FROM \"{$tbl}\"");
                    $cnt = $cntStmt !== false ? (int)$cntStmt->fetchColumn() : 0;
                    $tables[] = [
                        'name' => $tbl,
                        'rows' => $cnt,
                        'size_bytes' => 0,
                    ];
                }
            } else {
                $stmt = $pdo->query("SHOW TABLE STATUS");
                if ($stmt !== false) {
                    $rowsList = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($rowsList as $row) {
                        $name = (string)($row['Name'] ?? '');
                        if ($name === '') {
                            continue;
                        }
                        $rows = (int)($row['Rows'] ?? 0);
                        $dataLength = (int)($row['Data_length'] ?? 0);
                        $indexLength = (int)($row['Index_length'] ?? 0);
                        $tables[] = [
                            'name' => $name,
                            'rows' => $rows,
                            'size_bytes' => $dataLength + $indexLength,
                        ];
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('[inspection.service] getTables failed: ' . $e->getMessage());
            $tables = [];
        }

        return $tables;
    }

    public function getDatabaseSizeFormatted(): string
    {
        $driver = $this->connection->getDriver();

        if ($driver === 'sqlite' || $this->connection->isSqlite()) {
            $dbFile = (string)($_ENV['DB_SQLITE_DATABASE'] ?? ($_ENV['DB_DATABASE'] ?? ''));
            if (file_exists($dbFile)) {
                return $this->formatBytes((int)filesize($dbFile));
            }
            return '0 B';
        }

        try {
            $pdo = $this->getPdo();
            $stmt = $pdo->query("SELECT SUM(data_length + index_length) AS size FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()");
            $size = $stmt !== false ? (int)$stmt->fetchColumn() : 0;
            return $this->formatBytes($size);
        } catch (Throwable $e) {
            error_log('[inspection.service] getDatabaseSizeFormatted failed: ' . $e->getMessage());
            return '0 B';
        }
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $val = (float)$bytes;
        while ($val >= 1024 && $i < count($units) - 1) {
            $val /= 1024;
            $i++;
        }
        return round($val, 2) . ' ' . $units[$i];
    }

    public function setForeignKeyChecks(bool $enabled): void
    {
        $pdo = $this->getPdo();
        $val = $enabled ? '1' : '0';
        if ($this->isSqlite()) {
            if ($pdo instanceof PDO) {
                $pdo->exec("PRAGMA foreign_keys = {$val}");
            }
        } else {
            if ($pdo instanceof PDO) {
                $pdo->exec("SET FOREIGN_KEY_CHECKS = {$val}");
            }
        }
    }

    public function resetAutoIncrement(string $table, int $nextId): void
    {
        if ($this->isSqlite()) {
            return;
        }
        $this->assertIdentifier($table);
        $pdo = $this->getPdo();
        if ($pdo instanceof PDO) {
            $pdo->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = {$nextId}");
        }
    }

    private function assertIdentifier(string $identifier): void
    {
        if (preg_match('/^[a-zA-Z0-9_]+$/', $identifier) !== 1) {
            throw new \InvalidArgumentException('Invalid database identifier: ' . $identifier);
        }
    }
}
