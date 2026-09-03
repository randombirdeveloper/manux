<?php

declare(strict_types=1);

namespace App\Application\Admin\Roles;

use App\I18n\Translator;

final class PermissionCatalogService
{
    public function __construct(
        private readonly Translator $translator
    ) {}

    public function getPermissionGroups(): array
    {
        return [
            'threads' => [
                'title' => $this->translator->trans('permissions.groups.threads'),
                'permissions' => [
                    'thread.view' => $this->translator->trans('permissions.thread.view'),
                    'thread.create' => $this->translator->trans('permissions.thread.create'),
                    'thread.edit' => $this->translator->trans('permissions.thread.edit'),
                    'thread.edit_any' => $this->translator->trans('permissions.thread.edit_any'),
                    'thread.delete' => $this->translator->trans('permissions.thread.delete'),
                    'thread.delete_any' => $this->translator->trans('permissions.thread.delete_any'),
                    'thread.lock' => $this->translator->trans('permissions.thread.lock'),
                    'thread.pin' => $this->translator->trans('permissions.thread.pin'),
                ],
            ],
            'posts' => [
                'title' => $this->translator->trans('permissions.groups.posts'),
                'permissions' => [
                    'post.view' => $this->translator->trans('permissions.post.view'),
                    'post.create' => $this->translator->trans('permissions.post.create'),
                    'post.edit' => $this->translator->trans('permissions.post.edit'),
                    'post.edit_any' => $this->translator->trans('permissions.post.edit_any'),
                    'post.delete' => $this->translator->trans('permissions.post.delete'),
                    'post.delete_any' => $this->translator->trans('permissions.post.delete_any'),
                ],
            ],
            'categories' => [
                'title' => $this->translator->trans('permissions.groups.categories'),
                'permissions' => [
                    'category.view' => $this->translator->trans('permissions.category.view'),
                    'category.create' => $this->translator->trans('permissions.category.create'),
                    'category.edit' => $this->translator->trans('permissions.category.edit'),
                    'category.delete' => $this->translator->trans('permissions.category.delete'),
                ],
            ],
            'members' => [
                'title' => $this->translator->trans('permissions.groups.members'),
                'permissions' => [
                    'member.view' => $this->translator->trans('permissions.member.view'),
                    'member.create' => $this->translator->trans('permissions.member.create'),
                    'member.edit' => $this->translator->trans('permissions.member.edit'),
                    'member.delete' => $this->translator->trans('permissions.member.delete'),
                    'member.edit_role' => $this->translator->trans('permissions.member.edit_role'),
                ],
            ],
            'roles' => [
                'title' => $this->translator->trans('permissions.groups.roles'),
                'permissions' => [
                    'role.view' => $this->translator->trans('permissions.role.view'),
                    'role.create' => $this->translator->trans('permissions.role.create'),
                    'role.edit' => $this->translator->trans('permissions.role.edit'),
                    'role.delete' => $this->translator->trans('permissions.role.delete'),
                ],
            ],
            'appearance' => [
                'title' => $this->translator->trans('permissions.groups.themes'),
                'permissions' => [
                    'theme.view' => $this->translator->trans('permissions.theme.view'),
                    'theme.customize' => $this->translator->trans('permissions.theme.customize'),
                    'theme.install' => $this->translator->trans('permissions.theme.install'),
                    'plugin.view' => $this->translator->trans('permissions.plugin.view'),
                    'plugin.manage' => $this->translator->trans('permissions.plugin.manage'),
                ],
            ],
            'languages' => [
                'title' => $this->translator->trans('permissions.groups.languages'),
                'permissions' => [
                    'language.view' => $this->translator->trans('permissions.language.view'),
                    'language.edit' => $this->translator->trans('permissions.language.edit'),
                ],
            ],
            'moderation' => [
                'title' => $this->translator->trans('permissions.groups.moderation'),
                'permissions' => [
                    'pm.send' => $this->translator->trans('permissions.moderation.pm_audit'),
                    'pm.view_all' => $this->translator->trans('permissions.moderation.pm_audit'),
                    'moderation.view' => $this->translator->trans('permissions.moderation.view'),
                    'moderation.act' => $this->translator->trans('permissions.moderation.act'),
                ],
            ],
            'system' => [
                'title' => $this->translator->trans('permissions.groups.system'),
                'permissions' => [
                    'system.admin_access' => $this->translator->trans('permissions.system.admin_access'),
                    'settings.view' => $this->translator->trans('permissions.system.settings_view'),
                    'settings.edit' => $this->translator->trans('permissions.system.settings_edit'),
                    'system.logs' => $this->translator->trans('permissions.system.logs'),
                    'system.backups' => $this->translator->trans('permissions.system.backups'),
                ],
            ],
        ];
    }
}
