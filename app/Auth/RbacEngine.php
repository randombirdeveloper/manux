<?php

declare(strict_types=1);

namespace App\Auth;

use App\Auth\Contracts\PermissionCheckerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Permission;
use App\Domain\Entities\Role;
use App\Domain\Entities\RolePermission;
use App\I18n\Translator;

class RbacEngine implements PermissionCheckerInterface
{
    private EntityStoreInterface $em;
    private Translator $translator;
    private array $permissionCache = [];

    private array $inheritanceMap = [
        'super_admin' => ['administrator', 'moderator', 'vip_member', 'member'],
        'administrator' => ['moderator', 'vip_member', 'member'],
        'moderator' => ['member'],
        'vip_member' => ['member'],
        'member' => [],
        'banned' => [],
        'guest' => [],
    ];

    public function __construct(?EntityStoreInterface $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? new Translator();
    }

    public function getGuestRoleId(): int
    {
        $schemaManager = new \App\Settings\SettingsSchemaManager();
        return (int)$schemaManager->getSetting('default_guest_role_id', 7);
    }

    public function guestHasPermission(string $permissionSlug): bool
    {
        $guestRoleId = $this->getGuestRoleId();
        return $this->roleHasPermission($guestRoleId, $permissionSlug);
    }

    public function getInheritedRoleIds(int $roleId): array
    {
        $roles = [$roleId];
        $role = $this->em->find(Role::class, $roleId);
        $roleCode = ($role instanceof Role) ? ($role->code ?? $role->slug) : null;
        if ($roleCode !== null && isset($this->inheritanceMap[$roleCode])) {
            foreach ($this->inheritanceMap[$roleCode] as $inheritedCode) {
                $inheritedRole = $this->em->findOneBy(Role::class, ['code' => $inheritedCode])
                    ?? $this->em->findOneBy(Role::class, ['slug' => $inheritedCode]);
                if ($inheritedRole instanceof Role && $inheritedRole->id !== null) {
                    $roles[] = $inheritedRole->id;
                }
            }
        }
        return array_unique($roles);
    }

    public function roleHasPermission(int $roleId, string $permissionSlug): bool
    {
        if ($roleId === 1) {
            return true;
        }

        $cacheKey = "{$roleId}_{$permissionSlug}";
        if (isset($this->permissionCache[$cacheKey])) {
            return $this->permissionCache[$cacheKey];
        }

        $role = $this->em->find(Role::class, $roleId);
        if ($role instanceof Role && ($role->id === 1 || $role->code === 'super_admin' || $role->slug === 'super_admin')) {
            $this->permissionCache[$cacheKey] = true;
            return true;
        }

        $roleIdsToCheck = $this->getInheritedRoleIds($roleId);

        $perm = $this->em->findOneBy(Permission::class, ['slug' => $permissionSlug]);
        if (!$perm instanceof Permission || $perm->id === null) {
            $this->permissionCache[$cacheKey] = false;
            return false;
        }

        foreach ($roleIdsToCheck as $checkRoleId) {
            $rolePerm = $this->em->findOneBy(RolePermission::class, [
                'role_id' => $checkRoleId,
                'permission_id' => $perm->id,
            ]);

            if ($rolePerm !== null) {
                $this->permissionCache[$cacheKey] = true;
                return true;
            }
        }

        $this->permissionCache[$cacheKey] = false;
        return false;
    }

    public function getPermissionLabel(string $permissionKey, ?string $locale = null): string
    {
        $translationKey = str_starts_with($permissionKey, 'permissions.') ? $permissionKey : "permissions.{$permissionKey}";
        $translated = $this->translator->trans($translationKey, [], $locale);

        if ($translated === $translationKey) {
            return ucfirst(str_replace(['.', '_'], ' ', $permissionKey));
        }

        return $translated;
    }

    public function getAllPermissionsGrouped(?string $locale = null): array
    {
        $groupsConfig = [
            'threads' => [
                'title' => $this->translator->trans('permissions.groups.threads', [], $locale),
                'permissions' => [
                    'thread.view' => $this->getPermissionLabel('thread.view', $locale),
                    'thread.create' => $this->getPermissionLabel('thread.create', $locale),
                    'thread.edit' => $this->getPermissionLabel('thread.edit', $locale),
                    'thread.edit_any' => $this->getPermissionLabel('thread.edit_any', $locale),
                    'thread.delete' => $this->getPermissionLabel('thread.delete', $locale),
                    'thread.delete_any' => $this->getPermissionLabel('thread.delete_any', $locale),
                    'thread.lock' => $this->getPermissionLabel('thread.lock', $locale),
                    'thread.pin' => $this->getPermissionLabel('thread.pin', $locale),
                ],
            ],
            'posts' => [
                'title' => $this->translator->trans('permissions.groups.posts', [], $locale),
                'permissions' => [
                    'post.view' => $this->getPermissionLabel('post.view', $locale),
                    'post.create' => $this->getPermissionLabel('post.create', $locale),
                    'post.edit' => $this->getPermissionLabel('post.edit', $locale),
                    'post.edit_any' => $this->getPermissionLabel('post.edit_any', $locale),
                    'post.delete' => $this->getPermissionLabel('post.delete', $locale),
                    'post.delete_any' => $this->getPermissionLabel('post.delete_any', $locale),
                ],
            ],
            'categories' => [
                'title' => $this->translator->trans('permissions.groups.categories', [], $locale),
                'permissions' => [
                    'category.view' => $this->getPermissionLabel('category.view', $locale),
                    'category.create' => $this->getPermissionLabel('category.create', $locale),
                    'category.edit' => $this->getPermissionLabel('category.edit', $locale),
                    'category.delete' => $this->getPermissionLabel('category.delete', $locale),
                ],
            ],
            'members' => [
                'title' => $this->translator->trans('permissions.groups.members', [], $locale),
                'permissions' => [
                    'member.view' => $this->getPermissionLabel('member.view', $locale),
                    'member.create' => $this->getPermissionLabel('member.create', $locale),
                    'member.edit' => $this->getPermissionLabel('member.edit', $locale),
                    'member.delete' => $this->getPermissionLabel('member.delete', $locale),
                    'member.edit_role' => $this->getPermissionLabel('member.edit_role', $locale),
                ],
            ],
            'roles' => [
                'title' => $this->translator->trans('permissions.groups.roles', [], $locale),
                'permissions' => [
                    'role.view' => $this->getPermissionLabel('role.view', $locale),
                    'role.create' => $this->getPermissionLabel('role.create', $locale),
                    'role.edit' => $this->getPermissionLabel('role.edit', $locale),
                    'role.delete' => $this->getPermissionLabel('role.delete', $locale),
                ],
            ],
            'themes' => [
                'title' => $this->translator->trans('permissions.groups.themes', [], $locale),
                'permissions' => [
                    'theme.view' => $this->getPermissionLabel('theme.view', $locale),
                    'theme.customize' => $this->getPermissionLabel('theme.customize', $locale),
                    'theme.install' => $this->getPermissionLabel('theme.install', $locale),
                    'plugin.view' => $this->getPermissionLabel('plugin.view', $locale),
                    'plugin.manage' => $this->getPermissionLabel('plugin.manage', $locale),
                ],
            ],
            'moderation' => [
                'title' => $this->translator->trans('permissions.groups.moderation', [], $locale),
                'permissions' => [
                    'moderation.panel_access' => $this->getPermissionLabel('moderation.panel_access', $locale),
                    'moderation.view' => $this->getPermissionLabel('moderation.view', $locale),
                    'moderation.act' => $this->getPermissionLabel('moderation.act', $locale),
                    'moderation.pm_audit' => $this->getPermissionLabel('moderation.pm_audit', $locale),
                ],
            ],
            'system' => [
                'title' => $this->translator->trans('permissions.groups.system', [], $locale),
                'permissions' => [
                    'system.admin_access' => $this->getPermissionLabel('system.admin_access', $locale),
                    'system.settings_view' => $this->getPermissionLabel('system.settings_view', $locale),
                    'system.settings_edit' => $this->getPermissionLabel('system.settings_edit', $locale),
                    'system.logs' => $this->getPermissionLabel('system.logs', $locale),
                    'system.backups' => $this->getPermissionLabel('system.backups', $locale),
                ],
            ],
        ];

        return $groupsConfig;
    }
}
