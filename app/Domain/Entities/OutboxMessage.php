<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class OutboxMessage
{
    public ?int $id = null;
    public string $event_name = '';
    public string $event_type = '';
    public string $payload = '';
    public string $status = 'pending';
    public ?string $error = null;
    public ?int $tenant_id = 1;
    public string $created_at = '';
    public ?string $processed_at = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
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


