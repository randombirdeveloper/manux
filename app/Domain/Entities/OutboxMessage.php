<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\OutboxStatus;

class OutboxMessage
{
    public ?int $id = null;
    public string $event_name = '';
    public string $event_type = '';
    public string $payload = '';
    public int $status = 0;
    public ?string $error = null;
    public ?int $tenant_id = 1;
    public string $created_at = '';
    public ?string $processed_at = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->status = OutboxStatus::PENDING->value;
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

    public function isProcessed(): bool
    {
        return $this->getStatus() === OutboxStatus::PROCESSED;
    }

    public function isFailed(): bool
    {
        return $this->getStatus() === OutboxStatus::FAILED;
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
}
