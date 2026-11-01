<?php

declare(strict_types=1);

namespace App\Infrastructure\Authorization;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\Contracts\PermissionCheckerInterface;
use Framework\Contracts\Security\PermissionKeyInterface;
use App\Domain\Entities\Tenant;
use App\Domain\Entities\TenantMembership;
use App\Domain\Entities\User;
use App\Domain\Enums\SystemCapability;
use App\Domain\Enums\TenantMembershipStatus;
use App\Domain\Enums\UserStatus;
use App\Security\PermissionRegistry;
use App\Tenancy\TenantContext;

final class EntityManagerPrincipalAuthorization implements PrincipalAuthorizationInterface
{
    private PermissionRegistry $registry;

    public function __construct(
        private readonly EntityStoreInterface $entityManager,
        private readonly PermissionCheckerInterface $permissions,
        ?PermissionRegistry $registry = null
    ) {
        $this->registry = $registry ?? PermissionRegistry::getInstance();
    }

    public function allows(int $userId, PermissionKeyInterface|SystemCapability|string $permission, ?int $tenantId = null): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $user = $this->entityManager->find(User::class, $userId);
        if (!$user instanceof User || !$this->isUserActive($user)) {
            return false;
        }

        $permSlug = $this->registry->normalize($permission);
        if ($permSlug === '') {
            return false;
        }

        if ($user->role_id > 0 && $this->roleHasCapability((int)$user->role_id, SystemCapability::ROOT)) {
            return true;
        }

        $roleId = $this->roleId($userId, $tenantId);
        if ($roleId === null) {
            return false;
        }

        if ($this->roleHasCapability($roleId, SystemCapability::ROOT)) {
            return true;
        }

        if ($this->permissions->roleHasPermission($roleId, $permSlug)) {
            return true;
        }

        $implying = $this->registry->getImplyingPermissions($permSlug);
        if (!empty($implying)) {
            foreach ($implying as $parentSlug) {
                if ($this->permissions->roleHasPermission($roleId, $parentSlug)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function hasCapability(int $userId, PermissionKeyInterface|SystemCapability|string $capability, ?int $tenantId = null): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $user = $this->entityManager->find(User::class, $userId);
        if (!$user instanceof User || !$this->isUserActive($user)) {
            return false;
        }

        if ($user->role_id > 0 && $this->roleHasCapability((int)$user->role_id, SystemCapability::ROOT)) {
            return true;
        }

        $roleId = $this->roleId($userId, $tenantId);
        if ($roleId === null) {
            return false;
        }

        return $this->roleHasCapability($roleId, $capability);
    }

    public function roleHasCapability(int $roleId, PermissionKeyInterface|SystemCapability|string $capability): bool
    {
        if ($roleId <= 0) {
            return false;
        }

        $capSlug = $this->registry->normalize($capability);
        if ($capSlug === '') {
            return false;
        }

        if ($capSlug === SystemCapability::ROOT->value) {
            return $this->permissions->roleHasPermission($roleId, SystemCapability::ROOT->value);
        }

        if ($this->permissions->roleHasPermission($roleId, SystemCapability::ROOT->value)) {
            return true;
        }

        return $this->permissions->roleHasPermission($roleId, $capSlug);
    }

    public function roleId(int $userId, ?int $tenantId = null): ?int
    {
        if ($userId < 1) {
            return null;
        }

        $user = $this->entityManager->find(User::class, $userId);
        if (!$user instanceof User || !$this->isUserActive($user)) {
            return null;
        }

        if ($user->role_id > 0 && $this->roleHasCapability((int)$user->role_id, SystemCapability::ROOT)) {
            return (int)$user->role_id;
        }

        $targetTenantId = $tenantId ?? $this->resolveCurrentNumericTenantId();

        $membership = $this->entityManager->findOneBy(TenantMembership::class, [
            'tenant_id' => $targetTenantId,
            'user_id' => $userId,
        ]);

        if ($membership instanceof TenantMembership) {
            if ($membership->isActive() && $membership->role_id > 0) {
                return (int)$membership->role_id;
            }

            return null;
        }

        if ($targetTenantId === 1 && $user->role_id > 0) {
            return (int)$user->role_id;
        }

        return null;
    }

    public function roleCapabilities(int $roleId): array
    {
        if ($roleId <= 0) {
            return [];
        }

        $capabilities = [];
        foreach (SystemCapability::cases() as $cap) {
            if ($this->roleHasCapability($roleId, $cap)) {
                $capabilities[] = $cap->value;
            }
        }

        return $capabilities;
    }

    public function userCapabilities(int $userId, ?int $tenantId = null): array
    {
        $roleId = $this->roleId($userId, $tenantId);
        if ($roleId === null) {
            return [];
        }

        return $this->roleCapabilities($roleId);
    }

    private function isUserActive(User $user): bool
    {
        if ($user->deleted_at !== null && $user->deleted_at !== '') {
            return false;
        }

        if (!$user->is_active) {
            return false;
        }

        $status = $user->getStatus();
        return $status === UserStatus::ACTIVE;
    }

    private function resolveCurrentNumericTenantId(): int
    {
        $tenantSlug = TenantContext::getTenantId();
        if ($tenantSlug === 'default' || $tenantSlug === '') {
            return 1;
        }

        $tenant = $this->entityManager->findOneBy(Tenant::class, ['slug' => $tenantSlug]);
        if ($tenant instanceof Tenant && $tenant->id !== null) {
            return (int)$tenant->id;
        }

        return 1;
    }
}
