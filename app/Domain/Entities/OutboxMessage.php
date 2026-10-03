<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\OutboxStatus;
use App\Events\EventEnvelope;

class OutboxMessage
{
    public ?int $id = null;
    public ?string $event_id = null;
    public string $event_name = '';
    public string $event_type = '';
    public int $schema_version = 1;
    public string $payload = '';
    public int $status = 0;
    public ?string $error = null;
    public ?string $error_class = null;
    public mixed $tenant_id = 1;
    public ?string $aggregate_type = null;
    public ?string $aggregate_id = null;
    public ?string $correlation_id = null;
    public ?string $causation_id = null;
    public int $attempts = 0;
    public ?string $claim_token = null;
    public ?string $lease_expires_at = null;
    public ?string $available_at = null;
    public string $created_at = '';
    public ?string $processed_at = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->status = OutboxStatus::PENDING->value;
        $this->event_id = bin2hex(random_bytes(16));
    }

    public function getStatus(): OutboxStatus
    {
        return OutboxStatus::fromValue($this->status);
    }

    public function setStatus(int|string|OutboxStatus $status): void
    {
        $this->status = OutboxStatus::fromValue($status)->value;
    }

    public function isPending(): bool
    {
        return $this->getStatus() === OutboxStatus::PENDING;
    }

    public function isProcessing(): bool
    {
        return $this->getStatus() === OutboxStatus::PROCESSING;
    }

    public function isProcessed(): bool
    {
        return $this->getStatus() === OutboxStatus::PROCESSED;
    }

    public function isFailed(): bool
    {
        return $this->getStatus() === OutboxStatus::FAILED;
    }

    public function isDeadLetter(): bool
    {
        return $this->getStatus() === OutboxStatus::DEAD_LETTER;
    }

    public function getEventType(): string
    {
        return $this->event_name !== '' ? $this->event_name : $this->event_type;
    }

    public function setEventType(string $eventType): void
    {
        $this->event_type = $eventType;
        $this->event_name = $eventType;
    }

    public function toEnvelope(): EventEnvelope
    {
        $payloadData = is_string($this->payload)
            ? (array)json_decode($this->payload, true)
            : (array)$this->payload;

        return new EventEnvelope(
            $this->getEventType(),
            $payloadData,
            $this->event_id ?? (string)$this->id,
            $this->schema_version,
            (string)$this->tenant_id,
            $this->aggregate_type,
            $this->aggregate_id,
            $this->created_at,
            $this->correlation_id,
            $this->causation_id
        );
    }
}
