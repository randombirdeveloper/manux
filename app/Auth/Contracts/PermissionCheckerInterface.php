<?php

declare(strict_types=1);

namespace App\Auth\Contracts;

interface PermissionCheckerInterface
{
    public function roleHasPermission(int $roleId, string $permissionSlug): bool;
}
