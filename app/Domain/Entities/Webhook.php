<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\WebhookStatus;

class Webhook
{
    public ?int $id = null;
    public string $event = '';
    public string $target_url = '';
    public string $secret = '';
    public int $status = 1;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->status = WebhookStatus::ACTIVE->value;
    }

    public function getStatus(): WebhookStatus
    {
        return WebhookStatus::fromValue($this->status);
    }

    public function setStatus(int|string|WebhookStatus $status): void
    {
        $this->status = WebhookStatus::fromValue($status)->value;
    }

    public function isActive(): bool
    {
        return $this->getStatus() === WebhookStatus::ACTIVE;
    }
}
