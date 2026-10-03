<?php

declare(strict_types=1);

namespace App\Database\Backup;

use App\Database\Connection;
use PDO;

final class BackupVerificationService
{
    private Connection $connection;
    private DatabaseBackupService $backupService;

    public function __construct(
        ?Connection $connection = null,
        ?DatabaseBackupService $backupService = null
    ) {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->backupService = $backupService ?? new DatabaseBackupService($this->connection);
    }

    public function verify(string $tempDumpPath, ?PDO $targetPdo = null, bool $exportFirst = true): array
    {
        $startTime = microtime(true);
        $sourcePdo = $this->connection->getPdo();

        if ($exportFirst) {
            $this->backupService->exportSql($tempDumpPath);
        }

        if (!file_exists($tempDumpPath) || filesize($tempDumpPath) === 0) {
            return [
                'status' => 'failed',
                'error' => 'empty_or_missing_dump',
                'duration_ms' => (microtime(true) - $startTime) * 1000.0,
                'tables_verified' => 0,
                'total_rows' => 0,
            ];
        }

        $verifyPdo = $targetPdo ?? new PDO('sqlite::memory:');
        $verifyPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $sqlContent = (string)file_get_contents($tempDumpPath);
        $statements = $this->backupService->splitSqlStatements($sqlContent);

        try {
            foreach ($statements as $stmt) {
                $trimmed = trim($stmt);
                if ($trimmed !== '') {
                    $verifyPdo->exec($trimmed);
                }
            }
        } catch (\Throwable $e) {
            @unlink($tempDumpPath);
            return [
                'status' => 'failed',
                'error' => 'sql_execution_failed: ' . $e->getMessage(),
                'duration_ms' => round((microtime(true) - $startTime) * 1000.0, 2),
                'tables_verified' => 0,
                'total_rows_original' => 0,
                'total_rows_restored' => 0,
                'parity' => false,
                'tables' => [],
            ];
        }

        $sourceTables = $this->getTableNames($sourcePdo);
        $targetTables = $this->getTableNames($verifyPdo);
        $targetTableMap = array_flip($targetTables);
        $tableReports = [];
        $totalRowsOriginal = 0;
        $totalRowsRestored = 0;
        $allMatched = true;

        foreach ($sourceTables as $table) {
            if (!isset($targetTableMap[$table])) {
                $allMatched = false;
                $srcCount = $this->getRowCount($sourcePdo, $table);
                $tableReports[$table] = [
                    'original_rows' => $srcCount,
                    'restored_rows' => 0,
                    'parity' => false,
                    'error' => 'table_missing_in_restore',
                ];
                if ($srcCount > 0) {
                    $totalRowsOriginal += $srcCount;
                }
                continue;
            }

            $srcCount = $this->getRowCount($sourcePdo, $table);
            $tgtCount = $this->getRowCount($verifyPdo, $table);

            $matched = ($srcCount >= 0 && $tgtCount >= 0 && $srcCount === $tgtCount);
            if (!$matched) {
                $allMatched = false;
            }

            if ($srcCount > 0) {
                $totalRowsOriginal += $srcCount;
            }
            if ($tgtCount > 0) {
                $totalRowsRestored += $tgtCount;
            }

            $tableReports[$table] = [
                'original_rows' => $srcCount,
                'restored_rows' => $tgtCount,
                'parity' => $matched,
            ];
        }

        @unlink($tempDumpPath);

        $durationMs = (microtime(true) - $startTime) * 1000.0;

        return [
            'status' => $allMatched ? 'verified' : 'mismatch',
            'tables_verified' => count($sourceTables),
            'total_rows_original' => $totalRowsOriginal,
            'total_rows_restored' => $totalRowsRestored,
            'parity' => $allMatched,
            'duration_ms' => round($durationMs, 2),
            'tables' => $tableReports,
        ];
    }

    private function getTableNames(mixed $pdo): array
    {
        if (!($pdo instanceof PDO)) {
            return [];
        }

        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            return $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
        }

        $stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        return $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
    }

    private function getRowCount(mixed $pdo, string $table): int
    {
        if (!($pdo instanceof PDO)) {
            return -1;
        }

        try {
            $safeTable = str_replace('`', '``', $table);
            $stmt = $pdo->query("SELECT COUNT(*) FROM `{$safeTable}`");
            return $stmt ? (int)$stmt->fetchColumn() : -1;
        } catch (\Throwable) {
            return -1;
        }
    }
}
