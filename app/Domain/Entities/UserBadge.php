<?php

declare(strict_types=1);

namespace App\Domain\Entities;
class UserBadge
{
    public int $user_id = 0;
    public int $badge_id = 0;
    public string $awarded_at = '';

    public function __construct()
    {
        $this->awarded_at = date('Y-m-d H:i:s');
    }
}

