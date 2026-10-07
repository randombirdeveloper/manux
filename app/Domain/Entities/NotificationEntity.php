<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class NotificationEntity
{
    public ?int $id = null;
    public int $user_id = 0;
    public string $type = '';
    public string $data = '{}';
    public int $is_read = 0;
    public ?string $read_at = null;
    public ?string $group_key = null;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
