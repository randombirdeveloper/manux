<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;

#[Entity(table: 'user_badges')]
class UserBadge
{
    #[Column(type: 'integer')]
    public int $user_id = 0;

    #[Column(type: 'integer')]
    public int $badge_id = 0;

    #[Column(type: 'string')]
    public string $awarded_at = '';

    public function __construct()
    {
        $this->awarded_at = date('Y-m-d H:i:s');
    }
}

