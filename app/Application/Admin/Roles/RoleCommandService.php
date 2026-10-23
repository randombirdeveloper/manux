<?php

declare(strict_types=1);

namespace App\Application\Admin\Roles;

use App\Auth\RbacEngine;
use App\Domain\Entities\Permission;
use App\Domain\Entities\Role;
use App\Domain\Entities\RoleInheritance;
use App\Domain\Entities\RolePermission;
use App\Domain\Entities\RoleTranslation;
use App\Domain\Enums\SystemCapability;
use App\Domain\ValueObjects\RoleBadgeDesign;
use App\Domain\ValueObjects\Slug;
use App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleInheritanceRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RolePermissionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleTranslationRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;
use InvalidArgumentException;
use RuntimeException;

final class RoleCommandService
{
    private readonly ?RoleTranslationRepositoryInterface $roleTranslations;
    private readonly ?RoleInheritanceRepositoryInterface $roleInheritances;

    public function __construct(
        private readonly RoleRepositoryInterface $roles,
        private readonly RolePermissionRepositoryInterface $rolePermissions,
        private readonly PermissionRepositoryInterface $permissions,
        private readonly ?TransactionManagerInterface $transactionManager = null,
        ?RoleTranslationRepositoryInterface $roleTranslations = null,
        ?RoleInheritanceRepositoryInterface $roleInheritances = null
    ) {
        $this->roleTranslations = $roleTranslations ?? (function_exists('app') && app()->has(RoleTranslationRepositoryInterface::class) ? app(RoleTranslationRepositoryInterface::class) : null);
        $this->roleInheritances = $roleInheritances ?? (function_exists('app') && app()->has(RoleInheritanceRepositoryInterface::class) ? app(RoleInheritanceRepositoryInterface::class) : null);
    }

    public function createRole(string $name, ?string $description = null, ?string $color = null, ?string $icon = null, array $translations = []): Role
    {
        $badgeDesign = new RoleBadgeDesign(text: mb_strtoupper($name, 'UTF-8'), bgColor: $color ?? '#E0233F', icon: $icon ?? 'fa-shield');
        $badge = json_encode($badgeDesign->toArray(), JSON_UNESCAPED_UNICODE) ?: null;
        return $this->createRoleWithBadge($name, $description ?? '', $badge, 100, 20, $translations);
    }

    public function createRoleWithBadge(string $name, string $description, ?string $badgeJson, int $maxDmMessages = 100, int $maxDmConversations = 20, array $translations = []): Role
    {
        return $this->transactional(function () use ($name, $description, $badgeJson, $maxDmMessages, $maxDmConversations, $translations): Role {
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

            if ($role->id !== null && !empty($translations)) {
                $this->setRoleTranslations($role->id, $translations);
            }

            $this->invalidateRbacCache();
            return $role;
        });
    }

    public function updateRole(int $roleId, string $name, string $description, ?string $badgeJson, ?int $maxDmMessages = null, ?int $maxDmConversations = null, array $translations = [], ?string $slug = null, ?string $code = null): ?Role
    {
        return $this->transactional(function () use ($roleId, $name, $description, $badgeJson, $maxDmMessages, $maxDmConversations, $translations, $slug, $code): ?Role {
            $role = $this->roles->find($roleId);
            if (!$role instanceof Role) {
                return null;
            }

            $role->name = $name;
            $role->description = $description;
            if ($slug !== null && trim($slug) !== '') {
                $role->slug = trim($slug);
            }
            if ($code !== null && trim($code) !== '') {
                $role->code = trim($code);
            }
            $role->badge = $badgeJson;
            if ($maxDmMessages !== null) {
                $role->max_dm_messages = $maxDmMessages;
            }
            if ($maxDmConversations !== null) {
                $role->max_dm_conversations = $maxDmConversations;
            }
            $role->updated_at = date('Y-m-d H:i:s');
            $this->roles->save($role);

            if (!empty($translations)) {
                $this->setRoleTranslations($roleId, $translations);
            }

            $this->invalidateRbacCache();
            return $role;
        });
    }

    public function updateRolePermissions(int $roleId, array $permissionKeys, ?int $operatorUserId = null): bool
    {
        return $this->transactional(function () use ($roleId, $permissionKeys, $operatorUserId): bool {
            $currentPerms = $this->getRolePermissionSlugs($roleId);
            $hadRoot = in_array(SystemCapability::ROOT->value, $currentPerms, true);
            $willHaveRoot = in_array(SystemCapability::ROOT->value, $permissionKeys, true);

            $effectiveOperatorId = $operatorUserId ?? (int)($_SESSION['user_id'] ?? $_SESSION['admin_user_id'] ?? $_SESSION['user']['id'] ?? 0);
            if ($hadRoot !== $willHaveRoot && ($effectiveOperatorId <= 0 || !$this->userHasRootCapability($effectiveOperatorId))) {
                throw new RuntimeException("Only an operator with root capability may grant or revoke root capabilities.");
            }

            if ($hadRoot && !$willHaveRoot && $this->countOtherRolesWithRootCapability($roleId) < 1) {
                throw new RuntimeException("Cannot remove root capability. At least one root-capable role must remain in the system.");
            }

            $this->rolePermissions->deleteByRole($roleId);
            foreach ($permissionKeys as $permKey) {
                $perm = $this->permissions->findBySlug((string)$permKey) ?? $this->permissions->findByName((string)$permKey);
                if ($perm instanceof Permission && $perm->id !== null) {
                    $rp = new RolePermission();
                    $rp->role_id = $roleId;
                    $rp->permission_id = (int)$perm->id;
                    $rp->permission = (string)$perm->slug;
                    $this->rolePermissions->save($rp);
                }
            }

            $this->invalidateRbacCache();
            return true;
        });
    }

    public function setRoleTranslations(int $roleId, array $translations): void
    {
        if ($this->roleTranslations === null) {
            return;
        }
        foreach ($translations as $locale => $data) {
            $name = (string)($data['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $existing = $this->roleTranslations->findByRoleAndLocale($roleId, (string)$locale);
            $translation = $existing ?? new RoleTranslation();
            $translation->role_id = $roleId;
            $translation->locale = (string)$locale;
            $translation->name = $name;
            $translation->description = isset($data['description']) ? (string)$data['description'] : null;
            $translation->badge_text = isset($data['badge_text']) ? (string)$data['badge_text'] : $name;
            $translation->updated_at = date('Y-m-d H:i:s');
            $this->roleTranslations->save($translation);
        }
    }

    public function setRoleInheritances(int $parentRoleId, array $childRoleIds): void
    {
        if (in_array($parentRoleId, $childRoleIds, true)) {
            throw new InvalidArgumentException("A role cannot inherit from itself.");
        }
        foreach ($childRoleIds as $childId) {
            if ($this->detectInheritanceCycle((int)$childId, $parentRoleId)) {
                throw new InvalidArgumentException("Cyclic role inheritance detected between role {$parentRoleId} and role {$childId}.");
            }
        }
        if ($this->roleInheritances !== null) {
            $this->roleInheritances->deleteByParentRole($parentRoleId);
            $now = date('Y-m-d H:i:s');
            foreach ($childRoleIds as $childId) {
                $inh = new RoleInheritance();
                $inh->parent_role_id = $parentRoleId;
                $inh->child_role_id = (int)$childId;
                $inh->created_at = $now;
                $this->roleInheritances->save($inh);
            }
        }
        $this->invalidateRbacCache();
    }

    public function deleteRole(int $roleId, ?int $operatorUserId = null): bool
    {
        return $this->transactional(function () use ($roleId): bool {
            $role = $this->roles->find($roleId);
            if (!$role instanceof Role) {
                return false;
            }
            $currentPerms = $this->getRolePermissionSlugs($roleId);
            if (in_array(SystemCapability::ROOT->value, $currentPerms, true) && $this->countOtherRolesWithRootCapability($roleId) < 1) {
                throw new RuntimeException("Cannot delete role. At least one root-capable role must remain in the system.");
            }

            $this->roleTranslations?->deleteByRole($roleId);
            $this->roleInheritances?->deleteByRole($roleId);
            $this->rolePermissions->deleteByRole($roleId);
            $this->roles->delete($role);

            $this->invalidateRbacCache();
            return true;
        });
    }

    private function detectInheritanceCycle(int $startRoleId, int $targetRoleId): bool
    {
        $visited = [];
        $queue = [$startRoleId];
        while (!empty($queue)) {
            $current = array_shift($queue);
            if ($current === $targetRoleId) {
                return true;
            }
            if (isset($visited[$current])) {
                continue;
            }
            $visited[$current] = true;
            $children = $this->roleInheritances?->findChildRoleIds($current) ?? [];
            foreach ($children as $c) {
                $queue[] = (int)$c;
            }
        }
        return false;
    }

    private function userHasRootCapability(int $userId): bool
    {
        if (function_exists('app') && app()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)) {
            $auth = app(\App\Application\Contracts\PrincipalAuthorizationInterface::class);
            return $auth->hasCapability($userId, SystemCapability::ROOT);
        }
        return false;
    }

    private function getRolePermissionSlugs(int $roleId): array
    {
        $rolePerms = $this->rolePermissions->findByRole($roleId);
        $slugs = [];
        foreach ($rolePerms as $rp) {
            if ($rp instanceof RolePermission) {
                if ($rp->permission !== '') {
                    $slugs[] = $rp->permission;
                } elseif ($rp->permission_id > 0) {
                    $p = $this->permissions->find($rp->permission_id);
                    if ($p instanceof Permission && $p->slug !== '') {
                        $slugs[] = $p->slug;
                    }
                }
            }
        }
        return array_unique($slugs);
    }

    private function countOtherRolesWithRootCapability(int $excludeRoleId): int
    {
        $rootPerm = $this->permissions->findBySlug(SystemCapability::ROOT->value);
        if (!$rootPerm instanceof Permission || $rootPerm->id === null) {
            return 0;
        }
        $all = $this->rolePermissions->findAll();
        $rootRoleIds = [];
        foreach ($all as $rp) {
            if ($rp instanceof RolePermission && (int)$rp->permission_id === (int)$rootPerm->id && (int)$rp->role_id !== $excludeRoleId) {
                $rootRoleIds[$rp->role_id] = true;
            }
        }
        return count($rootRoleIds);
    }

    private function invalidateRbacCache(): void
    {
        if (function_exists('app') && app()->has(\App\Auth\Contracts\PermissionCheckerInterface::class)) {
            $checker = app(\App\Auth\Contracts\PermissionCheckerInterface::class);
            if ($checker instanceof RbacEngine) {
                $checker->clearCache();
            }
        }
    }

    private function transactional(callable $callback): mixed
    {
        return $this->transactionManager !== null ? $this->transactionManager->transactional($callback) : $callback();
    }
}
