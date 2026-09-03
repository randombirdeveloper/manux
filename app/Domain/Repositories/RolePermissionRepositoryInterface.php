<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface RolePermissionRepositoryInterface
{
    public function findPermissionsByRole(int $roleId): array;

    public function sync(int $roleId, array $permissionIds): void;

    public function attach(int $roleId, int $permissionId): void;

    public function detach(int $roleId, int $permissionId): void;
}
