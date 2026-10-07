<?php

declare(strict_types=1);

namespace App\Database\LiveMigration;

use App\Database\Connection;
use App\Database\MemoryPdo;
use PDO;
use Throwable;

final class ZeroDowntimeMigrationGateway
{
    private MigrationMode $mode;
    private Connection $primary;
    private ?Connection $shadow;
    private ChangeStreamTracker $changeTracker;
    private array $metrics = [
        'primary_writes' => 0,
        'shadow_writes_success' => 0,
        'shadow_writes_failed' => 0,
        'total_shadow_latency_ms' => 0.0,
    ];

    public function __construct(
        Connection $primary,
        ?Connection $shadow = null,
        ?ChangeStreamTracker $changeTracker = null,
        MigrationMode $initialMode = MigrationMode::IDLE
    ) {
        $this->primary = $primary;
        $this->shadow = $shadow;
        $this->changeTracker = $changeTracker ?? new ChangeStreamTracker();
        $this->mode = $initialMode;
    }

    public function getMode(): MigrationMode
    {
        return $this->mode;
    }

    public function setMode(MigrationMode $mode): void
    {
        $this->mode = $mode;
    }

    public function getPrimaryConnection(): Connection
    {
        return $this->primary;
    }

    public function getShadowConnection(): ?Connection
    {
        return $this->shadow;
    }

    public function getChangeTracker(): ChangeStreamTracker
    {
        return $this->changeTracker;
    }

    public function getMetrics(): array
    {
        $shadowCount = $this->metrics['shadow_writes_success'] + $this->metrics['shadow_writes_failed'];
        $avgLatency = $shadowCount > 0 ? round($this->metrics['total_shadow_latency_ms'] / $shadowCount, 3) : 0.0;

        return [
            'primary_writes' => $this->metrics['primary_writes'],
            'shadow_writes_success' => $this->metrics['shadow_writes_success'],
            'shadow_writes_failed' => $this->metrics['shadow_writes_failed'],
            'average_shadow_latency_ms' => $avgLatency,
            'mode' => $this->mode->value,
            'pending_cdc_changes' => $this->changeTracker->pendingCount(),
        ];
    }

    public function executeMutation(
        string $table,
        string $operation,
        array $primaryKey,
        array $data,
        callable $primaryExecution
    ): mixed {
        $this->metrics['primary_writes']++;
        $result = $primaryExecution($this->primary->getPdo());

        if ($this->mode->allowsDualWrite()) {
            $record = $this->changeTracker->record($table, $operation, $primaryKey, $data);

            if ($this->shadow !== null) {
                $startShadow = microtime(true);
                try {
                    $this->applyChangeToConnection($this->shadow, $record);
                    $this->changeTracker->markReplayed($record->sequence);
                    $this->metrics['shadow_writes_success']++;
                } catch (Throwable) {
                    $this->metrics['shadow_writes_failed']++;
                } finally {
                    $this->metrics['total_shadow_latency_ms'] += (microtime(true) - $startShadow) * 1000;
                }
            }
        }

        return $result;
    }

    public function executeRead(callable $readExecution): mixed
    {
        return $readExecution($this->primary->getPdo());
    }

    public function replayPendingChanges(): int
    {
        $shadow = $this->shadow;
        if ($shadow === null) {
            return 0;
        }

        $pending = $this->changeTracker->getPendingChanges();
        $replayedCount = 0;

        foreach ($pending as $record) {
            try {
                $this->applyChangeToConnection($shadow, $record);
                $this->changeTracker->markReplayed($record->sequence);
                $replayedCount++;
            } catch (Throwable) {
                break;
            }
        }

        return $replayedCount;
    }

    public function cutover(): void
    {
        if ($this->shadow === null) {
            return;
        }

        $this->replayPendingChanges();
        $oldPrimary = $this->primary;
        $this->primary = $this->shadow;
        $this->shadow = $oldPrimary;
        $this->mode = MigrationMode::CUTOVER;
    }

    public function rollback(): void
    {
        if ($this->shadow === null) {
            return;
        }

        $oldPrimary = $this->primary;
        $this->primary = $this->shadow;
        $this->shadow = $oldPrimary;
        $this->mode = MigrationMode::ROLLBACK;
    }

    private function applyChangeToConnection(Connection $connection, ChangeRecord $record): void
    {
        $pdo = $connection->getPdo();
        $table = $record->table;
        $quotedTable = $this->quoteIdentifier($pdo, $table);

        if ($record->operation === 'insert') {
            $cols = array_keys($record->payload);
            if ($cols === []) {
                return;
            }
            $quotedCols = implode(', ', array_map(fn ($c) => $this->quoteIdentifier($pdo, $c), $cols));
            $placeholders = implode(', ', array_map(fn ($c) => ':' . $c, $cols));
            $sql = "INSERT INTO {$quotedTable} ({$quotedCols}) VALUES ({$placeholders})";
            $stmt = $pdo->prepare($sql);
            if ($stmt !== false) {
                $params = [];
                foreach ($cols as $col) {
                    $params[':' . $col] = $record->payload[$col] ?? null;
                }
                $stmt->execute($params);
            }
            return;
        }

        if ($record->operation === 'update') {
            $cols = array_keys($record->payload);
            if ($cols === []) {
                return;
            }
            $setClauses = implode(', ', array_map(fn ($c) => $this->quoteIdentifier($pdo, $c) . ' = :' . $c, $cols));
            $whereClauses = [];
            foreach (array_keys($record->primaryKey) as $pk) {
                $whereClauses[] = $this->quoteIdentifier($pdo, $pk) . ' = :pk_' . $pk;
            }
            $whereSql = implode(' AND ', $whereClauses);
            $sql = "UPDATE {$quotedTable} SET {$setClauses}" . ($whereSql !== '' ? " WHERE {$whereSql}" : '');
            $stmt = $pdo->prepare($sql);
            if ($stmt !== false) {
                $params = [];
                foreach ($cols as $col) {
                    $params[':' . $col] = $record->payload[$col] ?? null;
                }
                foreach ($record->primaryKey as $pk => $val) {
                    $params[':pk_' . $pk] = $val;
                }
                $stmt->execute($params);
            }
            return;
        }

        if ($record->operation === 'delete') {
            $whereClauses = [];
            foreach (array_keys($record->primaryKey) as $pk) {
                $whereClauses[] = $this->quoteIdentifier($pdo, $pk) . ' = :pk_' . $pk;
            }
            $whereSql = implode(' AND ', $whereClauses);
            $sql = "DELETE FROM {$quotedTable}" . ($whereSql !== '' ? " WHERE {$whereSql}" : '');
            $stmt = $pdo->prepare($sql);
            if ($stmt !== false) {
                $params = [];
                foreach ($record->primaryKey as $pk => $val) {
                    $params[':pk_' . $pk] = $val;
                }
                $stmt->execute($params);
            }
        }
    }

    private function quoteIdentifier(PDO|MemoryPdo $pdo, string $identifier): string
    {
        $driver = $pdo instanceof PDO ? (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'memory';
        if ($driver === 'sqlite' || $driver === 'memory') {
            return '"' . str_replace('"', '""', $identifier) . '"';
        }
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
