<?php

declare(strict_types=1);

namespace App\Domain\Entities;
class OutboxMessage
{
    public ?int $id = null;
    public string $event_name = '';

    public string $event_type = '';

    public function __set(string $name, mixed $value): void
    {
        if ($name === 'event_type') {
            $this->event_type = (string)$value;
            $this->event_name = (string)$value;
        }
    }

    public function __get(string $name): mixed
    {
        if ($name === 'event_type') {
            return $this->event_name !== '' ? $this->event_name : $this->event_type;
        }
        return null;
    }
    public string $payload = '';
    public string $status = 'pending';
    public string $created_at = '';
    public ?string $processed_at = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

