<?php

declare(strict_types=1);

namespace App\Plugins\UserBlockPlugin\Entities;

class UserBlock
{
    public ?int $id = null;
    public int $blocker_id = 0;
    public int $blocked_id = 0;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
