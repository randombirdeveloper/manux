<?php

declare(strict_types=1);

namespace App\Database\LiveMigration;

use App\Database\MemoryPdo;
use PDO;

final class DataIntegrityVerifier
{
    public function verifyParity(PDO|MemoryPdo $sourcePdo, PDO|MemoryPdo $targetPdo, array $tables = []): array
    {
        $startTime = microtime(true);
        $tablesToVerify = $tables !== [] ? $tables : $this->getCommonTables($sourcePdo, $targetPdo);

        $matched = [];
        $mismatched = [];

        foreach ($tablesToVerify as $table) {
            $sourceCount = $this->getTableRowCount($sourcePdo, $table);
            $targetCount = $this->getTableRowCount($targetPdo, $table);
            $sourceHash = $this->computeTableChecksum($sourcePdo, $table);
            $targetHash = $this->computeTableChecksum($targetPdo, $table);

            $isEqual = ($sourceCount === $targetCount && $sourceHash === $targetHash);

            if ($isEqual) {
                $matched[] = [
                    'table' => $table,
                    'row_count' => $sourceCount,
                    'checksum' => $sourceHash,
                ];
            } else {
                $mismatched[] = [
                    'table' => $table,
                    'source_row_count' => $sourceCount,
                    'target_row_count' => $targetCount,
                    'source_checksum' => $sourceHash,
                    'target_checksum' => $targetHash,
                ];
            }
        }

        $durationMs = round((microtime(true) - $startTime) * 1000, 2);

        return [
            'is_consistent' => $mismatched === [],
            'total_tables' => count($tablesToVerify),
            'matched_count' => count($matched),
            'mismatched_count' => count($mismatched),
            'matched' => $matched,
            'mismatched' => $mismatched,
            'duration_ms' => $durationMs,
        ];
    }

    public function getTableRowCount(PDO|MemoryPdo $pdo, string $table): int
    {
        $quoted = $this->quoteIdentifier($pdo, $table);
        $stmt = $pdo->query("SELECT COUNT(*) FROM {$quoted}");
        if ($stmt === false) {
            return -1;
        }
        return (int)$stmt->fetchColumn();
    }

    public function computeTableChecksum(PDO|MemoryPdo $pdo, string $table): string
    {
        $quoted = $this->quoteIdentifier($pdo, $table);
        $stmt = $pdo->query("SELECT * FROM {$quoted}");
        if ($stmt === false) {
            return 'ERROR';
        }

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($rows === false || $rows === []) {
            return hash('sha256', $table . ':empty');
        }

        $normalizedRows = [];
        foreach ($rows as $row) {
            ksort($row);
            $normalizedRows[] = json_encode($row);
        }
        sort($normalizedRows);

        return hash('sha256', implode("\n", $normalizedRows));
    }

    private function getCommonTables(PDO|MemoryPdo $sourcePdo, PDO|MemoryPdo $targetPdo): array
    {
        $sourceTables = $this->listTables($sourcePdo);
        $targetTables = $this->listTables($targetPdo);

        $common = array_values(array_intersect($sourceTables, $targetTables));
        $excluded = ['sqlite_sequence', 'sqlite_stat1', 'migration_locks', 'migrations'];

        return array_values(array_diff($common, $excluded));
    }

    private function listTables(PDO|MemoryPdo $pdo): array
    {
        $driver = $this->getDriver($pdo);
        if ($driver === 'sqlite' || $driver === 'memory') {
            $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            return $stmt !== false ? ($stmt->fetchAll(PDO::FETCH_COLUMN) ?: []) : [];
        }

        $stmt = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'");
        return $stmt !== false ? ($stmt->fetchAll(PDO::FETCH_COLUMN) ?: []) : [];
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
}
