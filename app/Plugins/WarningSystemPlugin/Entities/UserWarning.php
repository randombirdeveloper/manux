<?php

declare(strict_types=1);

namespace App\Plugins\WarningSystemPlugin\Entities;

class UserWarning
{
    public ?int $id = null;
    public int $user_id = 0;
    public int $moderator_id = 0;
    public ?int $reason_id = null;
    public ?string $custom_reason = null;
    public int $points = 20;
    public ?string $expires_at = null;
    public string $status = 'active';
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
