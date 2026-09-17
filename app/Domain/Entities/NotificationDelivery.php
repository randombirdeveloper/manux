<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\NotificationDeliveryStatus;

final class NotificationDelivery
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $user_id = 0;
    public string $channel = '';
    public string $period_key = '';
    public int $status = 1;
    public string $sent_at = '';
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->sent_at = date('Y-m-d H:i:s');
        $this->status = NotificationDeliveryStatus::SENT->value;
    }

    public function getStatus(): NotificationDeliveryStatus
    {
        return NotificationDeliveryStatus::fromValue($this->status);
    }

    public function setStatus(int|string|NotificationDeliveryStatus $status): void
    {
        $this->status = NotificationDeliveryStatus::fromValue($status)->value;
    }

    public function isPending(): bool
    {
        return $this->getStatus() === NotificationDeliveryStatus::PENDING;
    }

    public function isSent(): bool
    {
        return $this->getStatus() === NotificationDeliveryStatus::SENT;
    }

    public function isFailed(): bool
    {
        return $this->getStatus() === NotificationDeliveryStatus::FAILED;
    }

    public function isSkipped(): bool
    {
        return $this->getStatus() === NotificationDeliveryStatus::SKIPPED;
    }
}
