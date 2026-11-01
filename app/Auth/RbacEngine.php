<?php

declare(strict_types=1);

namespace App\Auth;

use App\Auth\Contracts\PermissionCheckerInterface;
use Framework\Contracts\Security\PermissionKeyInterface;
use App\Domain\Entities\Permission;
use App\Domain\Entities\Role;
use App\Domain\Enums\SystemCapability;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleInheritanceRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RolePermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Security\PermissionRegistry;
use App\Settings\SettingsSchemaManager;

class RbacEngine implements PermissionCheckerInterface
{
    private ?RoleRepositoryInterface $roles;
    private ?PermissionRepositoryInterface $permissions;
    private ?RolePermissionRepositoryInterface $rolePermissions;
    private ?RoleInheritanceRepositoryInterface $roleInheritances;
    private Translator $translator;
    private PermissionRegistry $registry;
    private array $permissionCache = [];

    public function __construct(
        ?RoleRepositoryInterface $roles = null,
        ?PermissionRepositoryInterface $permissions = null,
        ?RolePermissionRepositoryInterface $rolePermissions = null,
        ?Translator $translator = null,
        ?RoleInheritanceRepositoryInterface $roleInheritances = null,
        ?PermissionRegistry $registry = null
    ) {
        $this->roles = $roles ?? (function_exists('app') && app()->has(RoleRepositoryInterface::class) ? app(RoleRepositoryInterface::class) : null);
        $this->permissions = $permissions ?? (function_exists('app') && app()->has(PermissionRepositoryInterface::class) ? app(PermissionRepositoryInterface::class) : null);
        $this->rolePermissions = $rolePermissions ?? (function_exists('app') && app()->has(RolePermissionRepositoryInterface::class) ? app(RolePermissionRepositoryInterface::class) : null);
        $this->roleInheritances = $roleInheritances ?? (function_exists('app') && app()->has(RoleInheritanceRepositoryInterface::class) ? app(RoleInheritanceRepositoryInterface::class) : null);
        $this->registry = $registry ?? PermissionRegistry::getInstance();

        if ($this->permissions === null || $this->rolePermissions === null || $this->roles === null) {
            try {
                $em = function_exists('app') && app()->has(\App\Application\Contracts\EntityStoreInterface::class)
                    ? app(\App\Application\Contracts\EntityStoreInterface::class)
                    : (class_exists(\App\Database\EntityManager::class) ? new \App\Database\EntityManager() : null);

                if ($em instanceof \App\Application\Contracts\EntityStoreInterface) {
                    $this->permissions ??= new \App\Infrastructure\Persistence\EntityManagerPermissionRepository($em);
                    $this->rolePermissions ??= new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRolePermissionRepository($em);
                    $this->roles ??= new \App\Infrastructure\Persistence\EntityManagerRoleRepository($em);
                    $this->roleInheritances ??= new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRoleInheritanceRepository($em);
                }
            } catch (\Throwable $e) {
                $this->permissions = null;
                $this->rolePermissions = null;
                $this->roles = null;
                $this->roleInheritances = null;
            }
        }

        $this->translator = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());
    }

    public function getGuestRoleId(): int
    {
        $schemaManager = new SettingsSchemaManager();
        return (int)$schemaManager->getSetting('default_guest_role_id', 7);
    }

    public function guestHasPermission(PermissionKeyInterface|\BackedEnum|string $permissionSlug): bool
    {
        $guestRoleId = $this->getGuestRoleId();
        return $this->roleHasPermission($guestRoleId, $permissionSlug);
    }

    public function clearCache(): void
    {
        $this->permissionCache = [];
    }

    public function getInheritedRoleIds(int $roleId): array
    {
        if ($roleId <= 0) {
            return [];
        }

        $visited = [];
        $queue = [$roleId];

        while (!empty($queue)) {
            $current = array_shift($queue);
            if (isset($visited[$current])) {
                continue;
            }
            $visited[$current] = true;

            $dbChildIds = $this->roleInheritances?->findChildRoleIds($current);
            $childIds = !empty($dbChildIds) ? $dbChildIds : match ($current) {
                \App\Domain\Entities\Role::ROLE_SUPER_ADMIN => [\App\Domain\Entities\Role::ROLE_ADMIN, \App\Domain\Entities\Role::ROLE_MODERATOR, \App\Domain\Entities\Role::ROLE_MEMBER],
                \App\Domain\Entities\Role::ROLE_ADMIN => [\App\Domain\Entities\Role::ROLE_MODERATOR, \App\Domain\Entities\Role::ROLE_MEMBER],
                \App\Domain\Entities\Role::ROLE_MODERATOR => [\App\Domain\Entities\Role::ROLE_MEMBER],
                \App\Domain\Entities\Role::ROLE_VIP => [\App\Domain\Entities\Role::ROLE_MEMBER],
                default => [],
            };
            foreach ($childIds as $cid) {
                if (!isset($visited[$cid])) {
                    $queue[] = $cid;
                }
            }
        }

        return array_keys($visited);
    }

    public function roleHasPermission(int $roleId, PermissionKeyInterface|\BackedEnum|string $permissionSlug): bool
    {
        if ($roleId <= 0 || $this->permissions === null || $this->rolePermissions === null) {
            return false;
        }

        $canonicalSlug = $this->registry->normalize($permissionSlug);
        if ($canonicalSlug === '') {
            return false;
        }

        $cacheKey = "{$roleId}_{$canonicalSlug}";
        if (isset($this->permissionCache[$cacheKey])) {
            return $this->permissionCache[$cacheKey];
        }

        $roleIdsToCheck = $this->getInheritedRoleIds($roleId);

        if ($roleId === Role::ROLE_SUPER_ADMIN || in_array(Role::ROLE_SUPER_ADMIN, $roleIdsToCheck, true)) {
            $this->permissionCache[$cacheKey] = true;
            return true;
        }

        if ($canonicalSlug !== SystemCapability::ROOT->value) {
            $rootPerm = $this->permissions->findBySlug(SystemCapability::ROOT->value);
            if ($rootPerm instanceof Permission && $rootPerm->id !== null) {
                foreach ($roleIdsToCheck as $checkRoleId) {
                    $permissionIds = $this->rolePermissions->findPermissionsByRole($checkRoleId);
                    if (in_array((int)$rootPerm->id, $permissionIds, true)) {
                        $this->permissionCache[$cacheKey] = true;
                        return true;
                    }
                }
            }
        }

        $perm = $this->permissions->findBySlug($canonicalSlug);
        if ($perm instanceof Permission && $perm->id !== null) {
            foreach ($roleIdsToCheck as $checkRoleId) {
                $permissionIds = $this->rolePermissions->findPermissionsByRole($checkRoleId);
                if (in_array((int)$perm->id, $permissionIds, true)) {
                    $this->permissionCache[$cacheKey] = true;
                    return true;
                }
            }
        }

        $aliases = $this->registry->getAliases();
        foreach ($aliases as $aliasSlug => $targetKey) {
            if ($targetKey === $canonicalSlug) {
                $aliasPerm = $this->permissions->findBySlug($aliasSlug);
                if ($aliasPerm instanceof Permission && $aliasPerm->id !== null) {
                    foreach ($roleIdsToCheck as $checkRoleId) {
                        $permissionIds = $this->rolePermissions->findPermissionsByRole($checkRoleId);
                        if (in_array((int)$aliasPerm->id, $permissionIds, true)) {
                            $this->permissionCache[$cacheKey] = true;
                            return true;
                        }
                    }
                }
            }
        }

        $implied = $this->registry->getImplyingPermissions($canonicalSlug);
        if (!empty($implied)) {
            foreach ($implied as $impliedSlug) {
                if ($this->roleHasPermissionDirect($roleIdsToCheck, $impliedSlug)) {
                    $this->permissionCache[$cacheKey] = true;
                    return true;
                }
            }
        }

        $this->permissionCache[$cacheKey] = false;
        return false;
    }

    private function roleHasPermissionDirect(array $roleIdsToCheck, string $slug): bool
    {
        $perm = $this->permissions->findBySlug($slug);
        if (!$perm instanceof Permission || $perm->id === null) {
            return false;
        }

        foreach ($roleIdsToCheck as $checkRoleId) {
            $permissionIds = $this->rolePermissions->findPermissionsByRole($checkRoleId);
            if (in_array((int)$perm->id, $permissionIds, true)) {
                return true;
            }
        }

        return false;
    }

    public function getPermissionLabel(string|PermissionKeyInterface $permissionKey, ?string $locale = null): string
    {
        $normalized = $this->registry->normalize($permissionKey);
        $def = $this->registry->getDefinition($normalized);
        $translationKey = $def?->labelKey ?? (str_starts_with($normalized, 'permissions.') ? $normalized : "permissions.{$normalized}");
        $translated = $this->translator->trans($translationKey, [], $locale);

        if ($translated === $translationKey) {
            return ucfirst(str_replace(['.', '_'], ' ', $normalized));
        }

        return $translated;
    }

    public function getAllPermissionsGrouped(?string $locale = null): array
    {
        return $this->registry->getGroupedCatalog($locale, $this->translator);
    }
}
