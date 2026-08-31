<?php

declare(strict_types=1);

namespace App\Domain\Entities;
class RolePermission
{
    public ?int $id = null;
    public int $role_id = 0;
    public int $permission_id = 0;

    public string $permission = '';
}

