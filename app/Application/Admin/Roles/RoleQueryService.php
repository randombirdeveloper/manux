<?php

declare(strict_types=1);

namespace App\Application\Admin\Roles;

use App\Domain\Entities\Permission;
use App\Domain\Entities\Role;
use App\Domain\Entities\RolePermission;
use App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RolePermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

final class RoleQueryService
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
        private readonly RolePermissionRepositoryInterface $rolePermissions,
        private readonly PermissionRepositoryInterface $permissions,
        private readonly UserRepositoryInterface $users
    ) {
    }

    public function getAllRoles(): array
    {
        return $this->roles->findAll();
    }

    public function getRoleById(int $id): ?Role
    {
        return $this->roles->find($id);
    }

    public function getUserCountForRole(int $roleId): int
    {
        return $this->users->count(['role_id' => $roleId]);
    }

    public function getActivePermissionsForRole(int $roleId): array
    {
        $rolePerms = $this->rolePermissions->findByRole($roleId);
        $activePermissions = [];
        foreach ($rolePerms as $rp) {
            if ($rp instanceof RolePermission) {
                if ($rp->permission !== '') {
                    $activePermissions[] = $rp->permission;
                } elseif ($rp->permission_id > 0) {
                    $p = $this->permissions->find($rp->permission_id);
                    if ($p instanceof Permission && $p->slug !== '') {
                        $activePermissions[] = $p->slug;
                    }
                }
            }
        }
        return $activePermissions;
    }

    public function getRolePermissionsMap(): array
    {
        $all = $this->rolePermissions->findAll();
        $perms = $this->permissions->findAll();
        $permMap = [];
        foreach ($perms as $p) {
            if ($p instanceof Permission && $p->id !== null) {
                $permMap[$p->id] = $p->name;
            }
        }

        $map = [];
        foreach ($all as $rp) {
            if ($rp instanceof RolePermission && isset($permMap[$rp->permission_id])) {
                $map[$rp->role_id][] = $permMap[$rp->permission_id];
            }
        }
        return $map;
    }
}
