<?php

declare(strict_types=1);

namespace App\Application\Admin\Roles;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Permission;
use App\Domain\Entities\Role;
use App\Domain\Entities\RolePermission;
use App\Domain\ValueObjects\Slug;

final class RoleCommandService
{
    private EntityStoreInterface $entities;

    public function __construct(EntityStoreInterface $entities)
    {
        $this->entities = $entities;
    }

    public function createRole(string $name, ?string $description = null, ?string $color = null, ?string $icon = null): Role
    {
        return $this->entities->transactional(function () use ($name, $description, $color, $icon): Role {
            $role = new Role();
            $role->name = $name;
            $role->slug = Slug::fromTitle($name)->getValue();
            $role->description = $description;

            $badgeDesign = new \App\Domain\ValueObjects\RoleBadgeDesign(
                text: mb_strtoupper($name, 'UTF-8'),
                bgColor: $color ?? '#E0233F',
                icon: $icon ?? 'fa-shield'
            );
            $encodedBadge = json_encode($badgeDesign->toArray(), JSON_UNESCAPED_UNICODE);
            $role->badge = $encodedBadge !== false ? $encodedBadge : null;

            $this->entities->persist($role);
            $this->entities->flush();
            return $role;
        });
    }

    public function createRoleWithBadge(string $name, string $description, ?string $badgeJson): Role
    {
        return $this->entities->transactional(function () use ($name, $description, $badgeJson): Role {
            $role = new Role();
            $role->name = $name;
            $role->slug = Slug::fromTitle($name)->getValue();
            $role->description = $description;
            $role->is_system = false;
            $role->badge = $badgeJson;
            $role->created_at = date('Y-m-d H:i:s');
            $role->updated_at = date('Y-m-d H:i:s');

            $this->entities->persist($role);
            $this->entities->flush();
            return $role;
        });
    }

    public function updateRole(int $roleId, string $name, string $description, ?string $badgeJson): ?Role
    {
        return $this->entities->transactional(function () use ($roleId, $name, $description, $badgeJson): ?Role {
            $role = $this->entities->find(Role::class, $roleId);
            if (!$role instanceof Role) {
                return null;
            }

            $role->name = $name;
            $role->description = $description;
            $role->badge = $badgeJson;
            $role->updated_at = date('Y-m-d H:i:s');

            $this->entities->save($role);
            $this->entities->flush();
            return $role;
        });
    }

    public function updateRolePermissions(int $roleId, array $permissionKeys): bool
    {
        return $this->entities->transactional(function () use ($roleId, $permissionKeys): bool {
            $existing = $this->entities->findBy(RolePermission::class, ['role_id' => $roleId]);
            foreach ($existing as $rp) {
                $this->entities->remove($rp);
            }
            $this->entities->flush();

            foreach ($permissionKeys as $permKey) {
                $perm = $this->entities->findOneBy(Permission::class, ['slug' => $permKey])
                    ?? $this->entities->findOneBy(Permission::class, ['name' => $permKey]);
                if ($perm instanceof Permission && $perm->id !== null) {
                    $rp = new RolePermission();
                    $rp->role_id = $roleId;
                    $rp->permission_id = (int)$perm->id;
                    $rp->permission = (string)$perm->slug;
                    $this->entities->persist($rp);
                }
            }
            $this->entities->flush();
            return true;
        });
    }

    public function deleteRole(int $roleId): bool
    {
        return $this->entities->transactional(function () use ($roleId): bool {
            $role = $this->entities->find(Role::class, $roleId);
            if (!$role instanceof Role) {
                return false;
            }

            $rps = $this->entities->findBy(RolePermission::class, ['role_id' => $roleId]);
            foreach ($rps as $rp) {
                $this->entities->remove($rp);
            }

            $this->entities->remove($role);
            $this->entities->flush();
            return true;
        });
    }
}
