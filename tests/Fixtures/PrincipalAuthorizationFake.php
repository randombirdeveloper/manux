<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Application\Contracts\PrincipalAuthorizationInterface;

final class PrincipalAuthorizationFake implements PrincipalAuthorizationInterface
{
    public function __construct(
        private readonly array $roles = [],
        private readonly array $permissions = []
    ) {
    }

    public function allows(int $userId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $permission, ?int $tenantId = null): bool
    {
        $permStr = $permission instanceof \Framework\Contracts\Security\PermissionKeyInterface ? $permission->key() : ($permission instanceof \BackedEnum ? (string)$permission->value : $permission);
        return in_array($permStr, $this->permissions[$userId] ?? [], true);
    }

    public function roleId(int $userId, ?int $tenantId = null): ?int
    {
        $roleId = (int)($this->roles[$userId] ?? 0);
        return $roleId > 0 ? $roleId : null;
    }

    public function hasCapability(int $userId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $capability, ?int $tenantId = null): bool
    {
        return $this->allows($userId, $capability, $tenantId);
    }

    public function roleHasCapability(int $roleId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $capability): bool
    {
        $capStr = $capability instanceof \Framework\Contracts\Security\PermissionKeyInterface ? $capability->key() : ($capability instanceof \BackedEnum ? (string)$capability->value : $capability);
        return in_array($capStr, $this->permissions[$roleId] ?? [], true);
    }

    public function roleCapabilities(int $roleId): array
    {
        return $this->permissions[$roleId] ?? [];
    }

    public function userCapabilities(int $userId, ?int $tenantId = null): array
    {
        return $this->permissions[$userId] ?? [];
    }
}
