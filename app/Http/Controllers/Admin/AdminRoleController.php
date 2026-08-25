<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminRoleController
{
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $roles = [
            [
                'id' => 1,
                'name' => $this->translator->trans('admin.modules.roles.super_admin'),
                'description' => 'Full unrestricted system access & security management.',
                'users_count' => 3,
                'is_system' => true,
            ],
            [
                'id' => 2,
                'name' => $this->translator->trans('admin.modules.roles.admin'),
                'description' => 'Administrative privileges for member & content management.',
                'users_count' => 8,
                'is_system' => true,
            ],
            [
                'id' => 3,
                'name' => $this->translator->trans('admin.modules.roles.moderator'),
                'description' => 'Moderation queue inspection & topic management.',
                'users_count' => 15,
                'is_system' => false,
            ],
            [
                'id' => 4,
                'name' => $this->translator->trans('admin.modules.roles.vip_member'),
                'description' => 'Extended privileges & custom badges for loyal members.',
                'users_count' => 42,
                'is_system' => false,
            ],
            [
                'id' => 5,
                'name' => $this->translator->trans('admin.modules.roles.member'),
                'description' => 'Standard registered member permissions.',
                'users_count' => 1250,
                'is_system' => true,
            ],
            [
                'id' => 6,
                'name' => $this->translator->trans('admin.modules.roles.banned'),
                'description' => 'Restricted account with zero permissions.',
                'users_count' => 4,
                'is_system' => true,
            ],
        ];

        $rolesTable = TableBuilder::create()
            ->addColumn('id', 'ID', fn($val) => "<span class='font-mono text-dark-muted'>#{$val}</span>", 'left', true)
            ->addColumn('name', $this->translator->trans('admin.modules.roles.role_name'), function ($val, $row) {
                $badge = $row['is_system'] ? " <span class='px-2 py-0.5 rounded text-[10px] bg-dark-bg text-dark-muted border border-dark-border font-mono ml-2'>System</span>" : "";
                return "<span class='font-bold text-white text-sm'>{$val}</span>{$badge}";
            }, 'left', true)
            ->addColumn('description', $this->translator->trans('admin.modules.roles.role_description'), fn($val) => "<span class='text-dark-muted text-xs'>{$val}</span>", 'left', false)
            ->addColumn('users_count', $this->translator->trans('admin.modules.roles.users_count'), fn($val) => "<span class='px-2.5 py-1 rounded-full text-[11px] font-bold bg-brand-600/15 text-brand-500'>{$val} Users</span>", 'center', true)
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function ($val, $row) {
                $editUrl = route('admin.roles.edit', ['id' => $row['id']]);
                $label = __('admin.modules.roles.edit_permissions');
                return "<a href='{$editUrl}' class='bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all inline-flex items-center gap-1.5'>
                    <i class='fa-solid fa-key'></i>
                    <span>{$label}</span>
                </a>";
            }, 'right', false)
            ->setRows($roles);

        $html = $this->view->render('admin/roles', [
            'pageTitle' => $this->translator->trans('admin.modules.roles.title'),
            'activeRoute' => 'roles',
            'rolesTable' => $rolesTable,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function edit(Psr7Request $request): Psr7Response
    {
        $roleId = (int)($request->getQueryParams()['id'] ?? 1);
        
        $roleNames = [
            1 => $this->translator->trans('admin.modules.roles.super_admin'),
            2 => $this->translator->trans('admin.modules.roles.admin'),
            3 => $this->translator->trans('admin.modules.roles.moderator'),
            4 => $this->translator->trans('admin.modules.roles.vip_member'),
            5 => $this->translator->trans('admin.modules.roles.member'),
            6 => $this->translator->trans('admin.modules.roles.banned'),
        ];
        $roleName = $roleNames[$roleId] ?? 'Custom Role';

        $permissionGroups = [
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
                    'admin.access' => $this->translator->trans('permissions.system.admin_access'),
                    'settings.view' => $this->translator->trans('permissions.system.settings_view'),
                    'settings.edit' => $this->translator->trans('permissions.system.settings_edit'),
                    'system.logs' => $this->translator->trans('permissions.system.logs'),
                    'system.backups' => $this->translator->trans('permissions.system.backups'),
                ],
            ],
        ];

        $html = $this->view->render('admin/role-edit', [
            'pageTitle' => $this->translator->trans('admin.modules.roles.permissions_for', ['role' => $roleName]),
            'activeRoute' => 'roles',
            'roleId' => $roleId,
            'roleName' => $roleName,
            'permissionGroups' => $permissionGroups,
            'success' => null,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];
        $roleId = (int)($body['role_id'] ?? 1);
        
        $roleNames = [
            1 => $this->translator->trans('admin.modules.roles.super_admin'),
            2 => $this->translator->trans('admin.modules.roles.admin'),
            3 => $this->translator->trans('admin.modules.roles.moderator'),
            4 => $this->translator->trans('admin.modules.roles.vip_member'),
            5 => $this->translator->trans('admin.modules.roles.member'),
            6 => $this->translator->trans('admin.modules.roles.banned'),
        ];
        $roleName = $roleNames[$roleId] ?? 'Custom Role';

        $permissionGroups = [
            'threads' => [
                'title' => 'Konu ve Tartışma Yönetimi (Threads)',
                'permissions' => [
                    'thread.view' => 'Konuları Görüntüleme (View)',
                    'thread.create' => 'Yeni Konu Açma (Create)',
                    'thread.edit' => 'Kendi Konusunu Düzenleme (Edit Own)',
                    'thread.edit_any' => 'Tüm Konuları Düzenleme (Edit Any)',
                    'thread.delete' => 'Kendi Konusunu Silme (Delete Own)',
                    'thread.delete_any' => 'Tüm Konuları Silme (Delete Any)',
                    'thread.lock' => 'Konu Kilitleme/Açma (Lock/Unlock)',
                    'thread.pin' => 'Konu Sabitleme (Pin Sticky)',
                ],
            ],
        ];

        $html = $this->view->render('admin/role-edit', [
            'pageTitle' => $this->translator->trans('admin.modules.roles.permissions_for', ['role' => $roleName]),
            'activeRoute' => 'roles',
            'roleId' => $roleId,
            'roleName' => $roleName,
            'permissionGroups' => $permissionGroups,
            'success' => $this->translator->trans('admin.modules.roles.success_save'),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
