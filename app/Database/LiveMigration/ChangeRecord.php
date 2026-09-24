<?php

declare(strict_types=1);

namespace App\Database\LiveMigration;

final class ChangeRecord
{
    public function __construct(
        public int $sequence,
        public string $table,
        public string $operation,
        public array $primaryKey,
        public array $payload,
        public float $timestamp,
        public bool $replayed = false,
        public ?int $id = null
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sequence' => $this->sequence,
            'table' => $this->table,
            'operation' => $this->operation,
            'primary_key' => $this->primaryKey,
            'payload' => $this->payload,
            'timestamp' => $this->timestamp,
            'replayed' => $this->replayed,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            sequence: (int)($data['sequence'] ?? 0),
            table: (string)($data['table'] ?? ''),
            operation: (string)($data['operation'] ?? 'insert'),
            primaryKey: is_array($data['primary_key'] ?? null) ? $data['primary_key'] : [],
            payload: is_array($data['payload'] ?? null) ? $data['payload'] : [],
            timestamp: (float)($data['timestamp'] ?? microtime(true)),
            replayed: (bool)($data['replayed'] ?? false),
            id: isset($data['id']) ? (int)$data['id'] : null
        );
    }
}
