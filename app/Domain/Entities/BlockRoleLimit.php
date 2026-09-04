<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class BlockRoleLimit
{
    public int $role_id = 0;
    public int $max_blocks = 50;
}
