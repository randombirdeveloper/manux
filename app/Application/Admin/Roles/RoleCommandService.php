<?php

declare(strict_types=1);

namespace App\Application\Admin\Roles;

use App\Domain\Entities\Permission;
use App\Domain\Entities\Role;
use App\Domain\Entities\RolePermission;
use App\Domain\ValueObjects\RoleBadgeDesign;
use App\Domain\ValueObjects\Slug;
use App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RolePermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class RoleCommandService
{
    public function __construct(
        private readonly RoleRepositoryInterface $roles,
        private readonly RolePermissionRepositoryInterface $rolePermissions,
        private readonly PermissionRepositoryInterface $permissions,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
    }

    public function createRole(string $name, ?string $description = null, ?string $color = null, ?string $icon = null): Role
    {
        return $this->transactional(function () use ($name, $description, $color, $icon): Role {
            $role = new Role();
            $role->name = $name;
            $role->slug = Slug::fromTitle($name)->getValue();
            $role->description = $description;

            $badgeDesign = new RoleBadgeDesign(
                text: mb_strtoupper($name, 'UTF-8'),
                bgColor: $color ?? '#E0233F',
                icon: $icon ?? 'fa-shield'
            );
            $encodedBadge = json_encode($badgeDesign->toArray(), JSON_UNESCAPED_UNICODE);
            $role->badge = $encodedBadge !== false ? $encodedBadge : null;

            $this->roles->save($role);
            return $role;
        });
    }

    public function createRoleWithBadge(string $name, string $description, ?string $badgeJson, int $maxDmMessages = 100, int $maxDmConversations = 20): Role
    {
        return $this->transactional(function () use ($name, $description, $badgeJson, $maxDmMessages, $maxDmConversations): Role {
            $role = new Role();
            $role->name = $name;
            $role->slug = Slug::fromTitle($name)->getValue();
            $role->description = $description;
            $role->is_system = false;
            $role->badge = $badgeJson;
            $role->max_dm_messages = $maxDmMessages;
            $role->max_dm_conversations = $maxDmConversations;
            $role->created_at = date('Y-m-d H:i:s');
            $role->updated_at = date('Y-m-d H:i:s');

            $this->roles->save($role);
            return $role;
        });
    }

    public function updateRole(int $roleId, string $name, string $description, ?string $badgeJson, ?int $maxDmMessages = null, ?int $maxDmConversations = null): ?Role
    {
        return $this->transactional(function () use ($roleId, $name, $description, $badgeJson, $maxDmMessages, $maxDmConversations): ?Role {
            $role = $this->roles->find($roleId);
            if (!$role instanceof Role) {
                return null;
            }

            $role->name = $name;
            $role->description = $description;
            $role->badge = $badgeJson;
            if ($maxDmMessages !== null) {
                $role->max_dm_messages = $maxDmMessages;
            }
            if ($maxDmConversations !== null) {
                $role->max_dm_conversations = $maxDmConversations;
            }
            $role->updated_at = date('Y-m-d H:i:s');

            $this->roles->save($role);
            return $role;
        });
    }

    public function updateRolePermissions(int $roleId, array $permissionKeys): bool
    {
        return $this->transactional(function () use ($roleId, $permissionKeys): bool {
            $this->rolePermissions->deleteByRole($roleId);

            foreach ($permissionKeys as $permKey) {
                $perm = $this->permissions->findBySlug((string)$permKey)
                    ?? $this->permissions->findByName((string)$permKey);
                if ($perm instanceof Permission && $perm->id !== null) {
                    $rp = new RolePermission();
                    $rp->role_id = $roleId;
                    $rp->permission_id = (int)$perm->id;
                    $rp->permission = (string)$perm->slug;
                    $this->rolePermissions->save($rp);
                }
            }
            return true;
        });
    }

    public function deleteRole(int $roleId): bool
    {
        return $this->transactional(function () use ($roleId): bool {
            $role = $this->roles->find($roleId);
            if (!$role instanceof Role) {
                return false;
            }

            $this->rolePermissions->deleteByRole($roleId);
            $this->roles->delete($role);
            return true;
        });
    }

    private function transactional(callable $callback): mixed
    {
        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($callback);
        }
        return $callback();
    }
}
