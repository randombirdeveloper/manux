<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class NotificationPreference
{
    public ?int $id = null;
    public int $user_id = 0;
    public string $tenant_id = 'default';
    public bool $email_notifications = true;
    public bool $database_notifications = true;
    public bool $broadcast_notifications = true;
    public bool $sound_enabled = false;
    public string $sound_id = 'default';
    public string $digest_frequency = 'none';
    public ?int $quiet_hours_start = null;
    public ?int $quiet_hours_end = null;
}
