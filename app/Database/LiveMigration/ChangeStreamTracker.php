<?php

declare(strict_types=1);

namespace App\Database\LiveMigration;

final class ChangeStreamTracker
{
    private array $stream = [];
    private int $currentSequence = 0;

    public function record(string $table, string $operation, array $primaryKey, array $payload): ChangeRecord
    {
        $this->currentSequence++;
        $record = new ChangeRecord(
            sequence: $this->currentSequence,
            table: $table,
            operation: strtolower($operation),
            primaryKey: $primaryKey,
            payload: $payload,
            timestamp: microtime(true),
            replayed: false,
            id: $this->currentSequence
        );

        $this->stream[$this->currentSequence] = $record;

        return $record;
    }

    public function getPendingChanges(?int $afterSequence = null): array
    {
        $pending = [];
        foreach ($this->stream as $seq => $record) {
            if ($afterSequence !== null && $seq <= $afterSequence) {
                continue;
            }
            if (!$record->replayed) {
                $pending[] = $record;
            }
        }

        return $pending;
    }

    public function getAllChanges(): array
    {
        return array_values($this->stream);
    }

    public function markReplayed(int $sequence): void
    {
        if (isset($this->stream[$sequence])) {
            $this->stream[$sequence]->replayed = true;
        }
    }

    public function count(): int
    {
        return count($this->stream);
    }

    public function pendingCount(): int
    {
        $count = 0;
        foreach ($this->stream as $record) {
            if (!$record->replayed) {
                $count++;
            }
        }
        return $count;
    }

    public function clear(): void
    {
        $this->stream = [];
        $this->currentSequence = 0;
    }
}
