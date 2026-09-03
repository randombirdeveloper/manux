<?php

declare(strict_types=1);

namespace App\Application\Admin\Roles;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Permission;
use App\Domain\Entities\Role;
use App\Domain\Entities\RolePermission;
use App\Domain\Entities\User;

final class RoleQueryService
{
    private EntityStoreInterface $entities;

    public function __construct(EntityStoreInterface $entities)
    {
        $this->entities = $entities;
    }

    public function getAllRoles(): array
    {
        return $this->entities->findAll(Role::class);
    }

    public function getRoleById(int $id): ?Role
    {
        $role = $this->entities->find(Role::class, $id);
        return $role instanceof Role ? $role : null;
    }

    public function getUserCountForRole(int $roleId): int
    {
        return $this->entities->count(User::class, ['role_id' => $roleId]);
    }

    public function getActivePermissionsForRole(int $roleId): array
    {
        $rolePerms = $this->entities->findBy(RolePermission::class, ['role_id' => $roleId]);
        $activePermissions = [];
        foreach ($rolePerms as $rp) {
            if ($rp instanceof RolePermission) {
                if ($rp->permission !== '') {
                    $activePermissions[] = $rp->permission;
                } elseif ($rp->permission_id > 0) {
                    $p = $this->entities->find(Permission::class, $rp->permission_id);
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
        $all = $this->entities->findAll(RolePermission::class);
        $perms = $this->entities->findAll(Permission::class);
        $permMap = [];
        foreach ($perms as $p) {
            if ($p instanceof Permission) {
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
