<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\Contracts\PermissionCheckerInterface;

final class FakeAuthorization implements PrincipalAuthorizationInterface, PermissionCheckerInterface
{
    private array $permissions = [];
    private array $roles = [];

    private bool $allowAll = false;

    public function __construct(bool $allowAll = false)
    {
        $this->allowAll = $allowAll;
    }

    public function allows(int $userId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $permission, ?int $tenantId = null): bool
    {
        $permission = $permission instanceof \Framework\Contracts\Security\PermissionKeyInterface ? $permission->key() : ($permission instanceof \BackedEnum ? (string)$permission->value : $permission);
        $key = $userId . ':' . $permission;
        if (array_key_exists($key, $this->permissions)) {
            return (bool)$this->permissions[$key];
        }

        if ($this->allowAll) {
            return true;
        }

        return $this->permissions['*:' . $permission] ?? false;
    }

    public function roleId(int $userId, ?int $tenantId = null): ?int
    {
        return $this->roles[$userId] ?? 1;
    }

    public function hasCapability(int $userId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $capability, ?int $tenantId = null): bool
    {
        return $this->allows($userId, $capability, $tenantId);
    }

    public function roleHasCapability(int $roleId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $capability): bool
    {
        $capStr = $capability instanceof \Framework\Contracts\Security\PermissionKeyInterface ? $capability->key() : ($capability instanceof \BackedEnum ? (string)$capability->value : $capability);
        return $this->roleHasPermission($roleId, $capStr);
    }

    public function roleCapabilities(int $roleId): array
    {
        return [];
    }

    public function userCapabilities(int $userId, ?int $tenantId = null): array
    {
        return [];
    }

    public function roleHasPermission(int $roleId, \Framework\Contracts\Security\PermissionKeyInterface|\BackedEnum|string $permissionSlug): bool
    {
        $slug = $permissionSlug instanceof \Framework\Contracts\Security\PermissionKeyInterface ? $permissionSlug->key() : ($permissionSlug instanceof \BackedEnum ? (string)$permissionSlug->value : $permissionSlug);
        $key = 'role:' . $roleId . ':' . $slug;
        if (array_key_exists($key, $this->permissions)) {
            return (bool)$this->permissions[$key];
        }

        if ($this->allowAll) {
            return true;
        }

        return $this->permissions['*:' . $slug] ?? false;
    }

    public function allow(int $userId, string $permission): self
    {
        $this->permissions[$userId . ':' . $permission] = true;
        return $this;
    }

    public function deny(int $userId, string $permission): self
    {
        $this->permissions[$userId . ':' . $permission] = false;
        return $this;
    }

    public function allowRole(int $roleId, string $permission): self
    {
        $this->permissions['role:' . $roleId . ':' . $permission] = true;
        return $this;
    }

    public function setRoleId(int $userId, int $roleId): self
    {
        $this->roles[$userId] = $roleId;
        return $this;
    }
}
