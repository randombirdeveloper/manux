<?php

declare(strict_types=1);

namespace App\Database\LiveMigration;

use App\Database\MemoryPdo;
use PDO;
use RuntimeException;

final class SnapshotReplicator
{
    private int $chunkSize;

    public function __construct(int $chunkSize = 500)
    {
        $this->chunkSize = max(1, $chunkSize);
    }

    public function replicateTables(PDO|MemoryPdo $sourcePdo, PDO|MemoryPdo $targetPdo, array $tableNames = []): array
    {
        $startTime = microtime(true);
        $tables = $tableNames !== [] ? $tableNames : $this->discoverTables($sourcePdo);
        $stats = [
            'tables_replicated' => 0,
            'rows_copied' => 0,
            'tables' => [],
            'duration_ms' => 0.0,
        ];

        $this->setForeignKeys($targetPdo, false);

        try {
            foreach ($tables as $table) {
                if ($this->isExcludedTable($table)) {
                    continue;
                }

                $rowCount = $this->replicateTable($sourcePdo, $targetPdo, $table);
                $stats['tables_replicated']++;
                $stats['rows_copied'] += $rowCount;
                $stats['tables'][$table] = $rowCount;
            }
        } finally {
            $this->setForeignKeys($targetPdo, true);
        }

        $stats['duration_ms'] = round((microtime(true) - $startTime) * 1000, 2);

        return $stats;
    }

    public function replicateTable(PDO|MemoryPdo $sourcePdo, PDO|MemoryPdo $targetPdo, string $table): int
    {
        $countStmt = $sourcePdo->query("SELECT COUNT(*) FROM \"{$table}\"");
        if ($countStmt === false) {
            $countStmt = $sourcePdo->query("SELECT COUNT(*) FROM `{$table}`");
        }
        if ($countStmt === false) {
            return 0;
        }

        $totalRows = (int)$countStmt->fetchColumn();
        if ($totalRows === 0) {
            return 0;
        }

        $offset = 0;
        $copiedRows = 0;

        while ($offset < $totalRows) {
            $selectSql = "SELECT * FROM " . $this->quoteIdentifier($sourcePdo, $table) . " LIMIT {$this->chunkSize} OFFSET {$offset}";
            $stmt = $sourcePdo->query($selectSql);
            if ($stmt === false) {
                break;
            }

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($rows === false || $rows === []) {
                break;
            }

            $this->insertBatch($targetPdo, $table, $rows);
            $copiedRows += count($rows);
            $offset += $this->chunkSize;
        }

        return $copiedRows;
    }

    private function insertBatch(PDO|MemoryPdo $targetPdo, string $table, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $columns = array_keys($rows[0]);
        $quotedTable = $this->quoteIdentifier($targetPdo, $table);
        $quotedCols = implode(', ', array_map(fn ($c) => $this->quoteIdentifier($targetPdo, (string)$c), $columns));
        $placeholders = implode(', ', array_map(fn ($c) => ':' . (string)$c, $columns));

        $sql = "INSERT INTO {$quotedTable} ({$quotedCols}) VALUES ({$placeholders})";
        $stmt = $targetPdo->prepare($sql);
        if ($stmt === false) {
            throw new RuntimeException("Failed to prepare statement for table: {$table}");
        }

        foreach ($rows as $row) {
            $params = [];
            foreach ($columns as $col) {
                $params[':' . $col] = $row[$col] ?? null;
            }
            $stmt->execute($params);
        }
    }

    public function discoverTables(PDO|MemoryPdo $pdo): array
    {
        $driver = $this->getDriver($pdo);
        if ($driver === 'sqlite' || $driver === 'memory') {
            $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            if ($stmt === false) {
                return [];
            }
            return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }

        $stmt = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'");
        if ($stmt === false) {
            return [];
        }
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    private function setForeignKeys(PDO|MemoryPdo $pdo, bool $enabled): void
    {
        $driver = $this->getDriver($pdo);
        if ($driver === 'sqlite' || $driver === 'memory') {
            $val = $enabled ? 'ON' : 'OFF';
            $pdo->exec("PRAGMA foreign_keys = {$val}");
            return;
        }

        $val = $enabled ? '1' : '0';
        $pdo->exec("SET FOREIGN_KEY_CHECKS = {$val}");
    }

    private function getDriver(PDO|MemoryPdo $pdo): string
    {
        if ($pdo instanceof PDO) {
            return (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        }
        return 'memory';
    }

    private function quoteIdentifier(PDO|MemoryPdo $pdo, string $identifier): string
    {
        $driver = $this->getDriver($pdo);
        if ($driver === 'sqlite' || $driver === 'memory') {
            return '"' . str_replace('"', '""', $identifier) . '"';
        }
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    private function isExcludedTable(string $table): bool
    {
        $excluded = ['sqlite_sequence', 'sqlite_stat1', 'migration_locks'];
        return in_array($table, $excluded, true);
    }
}
