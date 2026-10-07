<?php

declare(strict_types=1);

namespace App\Application\Admin\Roles;

use App\Domain\Entities\Permission;
use App\Domain\Entities\Role;
use App\Domain\Entities\RolePermission;
use App\Domain\Entities\RoleTranslation;
use App\Domain\Enums\SystemCapability;
use App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleInheritanceRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RolePermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleTranslationRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

final class RoleQueryService
{
    private readonly ?RoleTranslationRepositoryInterface $roleTranslations;
    private readonly ?RoleInheritanceRepositoryInterface $roleInheritances;

    public function __construct(
        private readonly RoleRepositoryInterface $roles,
        private readonly RolePermissionRepositoryInterface $rolePermissions,
        private readonly PermissionRepositoryInterface $permissions,
        private readonly UserRepositoryInterface $users,
        ?RoleTranslationRepositoryInterface $roleTranslations = null,
        ?RoleInheritanceRepositoryInterface $roleInheritances = null
    ) {
        $this->roleTranslations = $roleTranslations ?? (function_exists('app') && app()->has(RoleTranslationRepositoryInterface::class) ? app(RoleTranslationRepositoryInterface::class) : null);
        $this->roleInheritances = $roleInheritances ?? (function_exists('app') && app()->has(RoleInheritanceRepositoryInterface::class) ? app(RoleInheritanceRepositoryInterface::class) : null);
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
        return array_unique($activePermissions);
    }

    public function getRolePermissionsMap(): array
    {
        $all = $this->rolePermissions->findAll();
        $perms = $this->permissions->findAll();
        $permMap = [];
        foreach ($perms as $p) {
            if ($p instanceof Permission && $p->id !== null) {
                $permMap[$p->id] = $p->slug !== '' ? $p->slug : $p->name;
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

    public function getRoleTranslations(int $roleId): array
    {
        $translations = $this->roleTranslations?->findByRole($roleId) ?? [];
        $result = [];
        foreach ($translations as $t) {
            if ($t instanceof RoleTranslation) {
                $result[$t->locale] = [
                    'locale' => $t->locale,
                    'name' => $t->name,
                    'description' => $t->description,
                    'badge_text' => $t->badge_text,
                ];
            }
        }
        return $result;
    }

    public function getRoleInheritances(int $roleId): array
    {
        return $this->roleInheritances?->findChildRoleIds($roleId) ?? [];
    }

    public function hasRootCapability(int $roleId): bool
    {
        $perms = $this->getActivePermissionsForRole($roleId);
        return in_array(SystemCapability::ROOT->value, $perms, true);
    }

    public function isRoleProtected(int $roleId): bool
    {
        $perms = $this->getActivePermissionsForRole($roleId);
        return in_array(SystemCapability::PROTECTED->value, $perms, true) || in_array(SystemCapability::ROOT->value, $perms, true);
    }
}
