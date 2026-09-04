<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\RolePermission;
use App\Domain\Repositories\RolePermissionRepositoryInterface as LegacyRolePermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RolePermissionRepositoryInterface;

class DatabaseRolePermissionRepository implements RolePermissionRepositoryInterface, LegacyRolePermissionRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function findAll(): array
    {
        return $this->entityStore->findAll(RolePermission::class);
    }

    public function findPermissionsByRole(int $roleId): array
    {
        $records = $this->entityStore->findBy(RolePermission::class, ['role_id' => $roleId]);
        return array_map(static fn (RolePermission $rp): int => (int)$rp->permission_id, $records);
    }

    public function findByRole(int $roleId): array
    {
        return $this->entityStore->findBy(RolePermission::class, ['role_id' => $roleId]);
    }

    public function sync(int $roleId, array $permissionIds): void
    {
        $this->entityStore->deleteWhere(RolePermission::class, ['role_id' => $roleId]);
        foreach ($permissionIds as $permId) {
            $rp = new RolePermission();
            $rp->role_id = $roleId;
            $rp->permission_id = (int)$permId;
            $this->entityStore->persist($rp);
        }
        $this->entityStore->flush();
    }

    public function attach(int $roleId, int $permissionId): void
    {
        if ($this->entityStore->exists(RolePermission::class, ['role_id' => $roleId, 'permission_id' => $permissionId])) {
            return;
        }

        $rp = new RolePermission();
        $rp->role_id = $roleId;
        $rp->permission_id = $permissionId;
        $this->entityStore->save($rp);
    }

    public function detach(int $roleId, int $permissionId): void
    {
        $this->entityStore->deleteWhere(RolePermission::class, ['role_id' => $roleId, 'permission_id' => $permissionId]);
    }

    public function deleteByRole(int $roleId): void
    {
        $this->entityStore->deleteWhere(RolePermission::class, ['role_id' => $roleId]);
    }

    public function save(RolePermission $rolePermission): void
    {
        $this->entityStore->save($rolePermission);
    }
}
