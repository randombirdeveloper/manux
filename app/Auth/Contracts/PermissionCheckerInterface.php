<?php

declare(strict_types=1);

namespace App\Auth\Contracts;

use Framework\Contracts\Security\PermissionKeyInterface;

interface PermissionCheckerInterface
{
    public function roleHasPermission(int $roleId, PermissionKeyInterface|\BackedEnum|string $permissionSlug): bool;
}
