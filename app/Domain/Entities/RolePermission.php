<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;

#[Entity(table: 'role_permissions')]
class RolePermission
{
    #[PrimaryKey(strategy: 'auto')]
    public ?int $id = null;

    #[Column(type: 'integer')]
    public int $role_id = 0;

    #[Column(type: 'integer')]
    public int $permission_id = 0;

    public string $permission = '';
}

