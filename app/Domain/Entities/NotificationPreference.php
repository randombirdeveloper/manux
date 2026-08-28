<?php

declare(strict_types=1);

namespace App\Domain\Entities;
class NotificationPreference
{
    public ?int $id = null;
    public int $user_id = 0;
    public bool $email_notifications = true;
    public bool $database_notifications = true;
    public bool $broadcast_notifications = true;
}
