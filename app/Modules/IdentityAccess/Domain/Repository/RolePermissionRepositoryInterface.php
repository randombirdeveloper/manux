<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

use App\Domain\Entities\RolePermission;

interface RolePermissionRepositoryInterface
{
    public function findAll(): array;

    public function findPermissionsByRole(int $roleId): array;

    public function findByRole(int $roleId): array;

    public function sync(int $roleId, array $permissionIds): void;

    public function attach(int $roleId, int $permissionId): void;

    public function detach(int $roleId, int $permissionId): void;

    public function deleteByRole(int $roleId): void;

    public function save(RolePermission $rolePermission): void;
}
