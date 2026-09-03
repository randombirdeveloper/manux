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

    public function allows(int $userId, string $permission): bool
    {
        if ($this->allowAll) {
            return true;
        }

        $key = $userId . ':' . $permission;
        return $this->permissions[$key] ?? ($this->permissions['*:' . $permission] ?? false);
    }

    public function roleId(int $userId): ?int
    {
        return $this->roles[$userId] ?? 1;
    }

    public function roleHasPermission(int $roleId, string $permissionSlug): bool
    {
        if ($this->allowAll) {
            return true;
        }

        $key = 'role:' . $roleId . ':' . $permissionSlug;
        return $this->permissions[$key] ?? ($this->permissions['*:' . $permissionSlug] ?? false);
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
