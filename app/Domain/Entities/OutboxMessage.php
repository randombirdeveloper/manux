<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'outbox_messages')]
class OutboxMessage
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'string')]
    public string $event_name = '';

    public string $event_type = '';

    public function __set(string $name, $value): void
    {
        if ($name === 'event_type') {
            $this->event_type = (string)$value;
            $this->event_name = (string)$value;
        }
    }

    public function __get(string $name)
    {
        if ($name === 'event_type') {
            return $this->event_name !== '' ? $this->event_name : $this->event_type;
        }
        return null;
    }

    #[Column(type: 'string')]
    public string $payload = '';

    #[Column(type: 'string')]
    public string $status = 'pending';

    #[Column(type: 'string')]
    public string $created_at = '';

    #[Column(type: 'string', nullable: true)]
    public ?string $processed_at = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}

