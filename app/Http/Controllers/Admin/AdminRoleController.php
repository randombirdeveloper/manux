<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Domain\Entities\Permission;
use App\Domain\Entities\RolePermission;
use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\Table\TableBuilder;
use App\ValueObjects\Slug;
use App\View\TemplateEngine;

class AdminRoleController
{
    private TemplateEngine $view;
    private Translator $translator;
    private EntityManager $em;
    private SettingsSchemaManager $settingsSchemaManager;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?EntityManager $em = null, ?SettingsSchemaManager $settingsSchemaManager = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
        $this->em = $em ?? new EntityManager();
        $this->settingsSchemaManager = $settingsSchemaManager ?? new SettingsSchemaManager();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $sessionSuccess = $_SESSION['flash_success'] ?? null;
        $sessionError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        $roles = $this->getRolesList();

        $defaultMemberRoleId = (int)$this->settingsSchemaManager->getSetting('default_member_role_id', 5);
        $defaultGuestRoleId = (int)$this->settingsSchemaManager->getSetting('default_guest_role_id', 7);

        $systemBadgeLabel = htmlspecialchars($this->translator->trans('admin.modules.roles.system_role_badge'));
        $defaultMemberBadgeLabel = htmlspecialchars($this->translator->trans('admin.modules.roles.default_role_badge'));
        $defaultGuestBadgeLabel = htmlspecialchars($this->translator->trans('admin.modules.roles.default_guest_badge'));

        $rolesTable = TableBuilder::create()
            ->addColumn('id', $this->translator->trans('admin.common.id'), fn($val) => "<span class='font-mono text-dark-muted'>#{$val}</span>", 'left', true)
            ->addColumn('name', $this->translator->trans('admin.modules.roles.role_name'), function ($val, $row) use ($systemBadgeLabel, $defaultMemberBadgeLabel, $defaultGuestBadgeLabel, $defaultMemberRoleId, $defaultGuestRoleId) {
                $roleNameText = htmlspecialchars((string)$val);
                $badgeInfo = $row['badge'] ?? ['text' => (string)$val, 'css' => 'bg-brand-600 text-white border-brand-600'];
                $badgeText = htmlspecialchars((string)($badgeInfo['text'] ?? $val));
                $badgeCss = htmlspecialchars((string)($badgeInfo['css'] ?? 'bg-brand-600 text-white border-brand-600'));

                $roleBadge = "<span class='px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase border {$badgeCss}'>{$badgeText}</span>";
                $sysTag = !empty($row['is_system']) ? "<span class='px-2 py-0.5 rounded text-[10px] bg-dark-bg text-dark-muted border border-dark-border font-mono'>{$systemBadgeLabel}</span>" : "";
                $defMemberTag = ((int)$row['id'] === $defaultMemberRoleId) ? "<span class='px-2 py-0.5 rounded text-[10px] bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 font-bold'>{$defaultMemberBadgeLabel}</span>" : "";
                $defGuestTag = ((int)$row['id'] === $defaultGuestRoleId) ? "<span class='px-2 py-0.5 rounded text-[10px] bg-blue-500/15 text-blue-400 border border-blue-500/30 font-bold'>{$defaultGuestBadgeLabel}</span>" : "";

                return "<div class='flex flex-col gap-1.5'>
                    <span class='text-white font-bold text-sm'>{$roleNameText}</span>
                    <div class='flex items-center gap-1.5 flex-wrap'>
                        {$roleBadge}
                        {$sysTag}
                        {$defMemberTag}
                        {$defGuestTag}
                    </div>
                </div>";
            }, 'left', true)
            ->addColumn('description', $this->translator->trans('admin.modules.roles.role_description'), fn($val) => "<span class='text-dark-muted text-xs'>" . htmlspecialchars((string)$val) . "</span>", 'left', false)
            ->addColumn('users_count', $this->translator->trans('admin.modules.roles.users_count'), fn($val) => "<span class='px-2.5 py-1 rounded-full text-[11px] font-bold bg-dark-bg text-white border border-dark-border'>{$val}</span>", 'center', true)
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function ($val, $row) {
                $editPermUrl = route('admin.roles.edit', ['id' => $row['id']]);
                $deleteUrl = route('admin.roles.delete', ['id' => $row['id']]);
                $labelPerm = htmlspecialchars($this->translator->trans('admin.common.edit'));
                $labelDelete = htmlspecialchars($this->translator->trans('admin.modules.roles.delete_role'));
                $isSystemAttr = !empty($row['is_system']) ? 'true' : 'false';

                $sysTitle = htmlspecialchars($this->translator->trans('admin.modules.roles.cannot_delete_system_role'));
                $confirmTitle = htmlspecialchars($this->translator->trans('admin.modules.roles.confirm_delete_title'));
                $confirmText = htmlspecialchars($this->translator->trans('admin.modules.roles.confirm_delete_text'));
                $btnYes = htmlspecialchars($this->translator->trans('admin.common.delete'));
                $btnNo = htmlspecialchars($this->translator->trans('admin.common.cancel'));

                $deleteBtnClass = !empty($row['is_system'])
                    ? 'opacity-40 cursor-not-allowed bg-dark-surface border border-dark-border text-dark-muted'
                    : 'bg-rose-600/15 hover:bg-rose-600 text-rose-400 hover:text-white border border-rose-600/30';

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$editPermUrl}' class='bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all inline-flex items-center gap-1.5 no-underline'>
                        <i class='fa-solid fa-pen-to-square text-[11px]'></i>
                        <span>{$labelPerm}</span>
                    </a>
                    <button type='button' data-action='delete-role' data-role-id='{$row['id']}' data-is-system='{$isSystemAttr}' data-delete-url='{$deleteUrl}' data-msg-system-title='{$sysTitle}' data-msg-confirm-title='{$confirmTitle}' data-msg-confirm-text='{$confirmText}' data-msg-confirm-yes='{$btnYes}' data-msg-confirm-no='{$btnNo}' class='font-semibold text-xs px-2.5 py-1.5 rounded-lg transition-all flex items-center gap-1.5 {$deleteBtnClass}'>
                        <i class='fa-solid fa-trash text-[11px]'></i>
                        <span>{$labelDelete}</span>
                    </button>
                </div>";
            }, 'right', false)
            ->setRows($roles)
            ->enableBulkActions(route('admin.roles'), [
                'delete' => ['label' => $this->translator->trans('admin.common.delete'), 'confirm' => true],
            ])
            ->enablePagination((int)($request->getQueryParams()['per_page'] ?? 10), (int)($request->getQueryParams()['page'] ?? 1));

        $html = $this->view->render('admin/roles/index', [
            'pageTitle' => $this->translator->trans('admin.modules.roles.title'),
            'activeRoute' => 'roles',
            'rolesTable' => $rolesTable,
            'rolesCount' => count($roles),
            'customRolesCount' => count(array_filter($roles, fn($r) => empty($r['is_system']))),
            'success' => $sessionSuccess,
            'error' => $sessionError,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function create(Psr7Request $request): Psr7Response
    {
        if ($request->getMethod() === 'GET') {
            $createForm = FormBuilder::create(route('admin.roles.create'), 'POST')
                ->setSubmitLabel($this->translator->trans('admin.modules.roles.create_role'))
                ->setSubmitClass('w-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs py-3 px-4 rounded-xl transition-all shadow-md shadow-brand-600/30 cursor-pointer border-0 mt-4')
                ->text('name', [
                    'label' => $this->translator->trans('admin.modules.roles.role_name'),
                    'placeholder' => 'örn. VIP Moderator',
                    'required' => true,
                    'icon' => 'fa-user-tag',
                ])
                ->text('badge_text', [
                    'label' => $this->translator->trans('admin.modules.roles.badge_text'),
                    'placeholder' => 'örn. VIP MODERATÖR',
                    'icon' => 'fa-id-badge',
                ])
                ->text('badge_css', [
                    'label' => $this->translator->trans('admin.modules.roles.badge_css'),
                    'placeholder' => 'bg-brand-600/15 text-brand-400 border-brand-600/30',
                    'icon' => 'fa-code',
                ])
                ->textarea('description', [
                    'label' => $this->translator->trans('admin.modules.roles.role_description'),
                    'placeholder' => 'Rol açıklaması...',
                    'rows' => 3,
                ]);

            $html = $this->view->render('admin/roles/create', [
                'pageTitle' => $this->translator->trans('admin.modules.roles.create_role'),
                'activeRoute' => 'roles',
                'formHtml' => $createForm->render(),
                'success' => null,
                'error' => null,
            ], 'layouts/admin');

            return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $body = $request->getParsedBody() ?? [];
        $name = trim((string)($body['name'] ?? ''));
        $description = trim((string)($body['description'] ?? ''));
        $badgeText = trim((string)($body['badge_text'] ?? ($name !== '' ? mb_strtoupper($name, 'UTF-8') : '')));
        $badgeCss = trim((string)($body['badge_css'] ?? 'bg-brand-600/15 text-brand-400 border-brand-600/30'));

        if ($name === '') {
            $_SESSION['flash_error'] = $this->translator->trans('admin.modules.roles.validation_name_required');
            return $this->redirect(route('admin.roles.create'));
        }

        $slugStr = (string)Slug::fromString($name);
        $role = new Role();
        $role->name = $name;
        $role->slug = $slugStr;
        $role->description = $description;
        $role->is_system = false;
        $role->badge = json_encode(['text' => $badgeText, 'css' => $badgeCss]);
        $role->created_at = date('Y-m-d H:i:s');
        $role->updated_at = date('Y-m-d H:i:s');

        try {
            $this->em->persist($role);
        } catch (\Throwable $e) {
            error_log('AdminRoleController create error: ' . $e->getMessage());
        }

        $_SESSION['flash_success'] = $this->translator->trans('admin.modules.roles.success_created');
        return $this->redirect(route('admin.roles'));
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];
        $roleId = (int)($body['role_id'] ?? 0);
        $name = trim((string)($body['name'] ?? ''));
        $description = trim((string)($body['description'] ?? ''));
        $badgeText = trim((string)($body['badge_text'] ?? ($name !== '' ? mb_strtoupper($name, 'UTF-8') : '')));
        $badgeCss = trim((string)($body['badge_css'] ?? 'bg-brand-600/15 text-brand-400 border-brand-600/30'));

        if ($roleId <= 0 || $name === '') {
            $_SESSION['flash_error'] = $this->translator->trans('admin.modules.roles.validation_name_required');
            return $this->redirect(route('admin.roles'));
        }

        $role = $this->em->find(Role::class, $roleId);
        if ($role !== null) {
            $role->name = $name;
            $role->description = $description;
            $role->badge = json_encode(['text' => $badgeText, 'css' => $badgeCss]);
            $role->updated_at = date('Y-m-d H:i:s');
            try {
                $this->em->persist($role);
            } catch (\Throwable $e) {
                error_log('AdminRoleController update error: ' . $e->getMessage());
            }
        }

        $_SESSION['flash_success'] = $this->translator->trans('admin.modules.roles.success_updated');
        return $this->redirect(route('admin.roles'));
    }

    public function delete(Psr7Request $request): Psr7Response
    {
        $uri = $request->getUri()?->getPath() ?? '';
        preg_match('#/roles/delete/(\d+)#', $uri, $matches);
        $roleId = isset($matches[1]) ? (int)$matches[1] : 0;

        $role = $this->em->find(Role::class, $roleId);
        if ($role !== null && !empty($role->is_system)) {
            $_SESSION['flash_error'] = $this->translator->trans('admin.modules.roles.cannot_delete_system_role');
            return $this->redirect(route('admin.roles'));
        }

        $systemRoleIds = [1, 2, 5, 6, 7];
        if (in_array($roleId, $systemRoleIds, true)) {
            $_SESSION['flash_error'] = $this->translator->trans('admin.modules.roles.cannot_delete_system_role');
            return $this->redirect(route('admin.roles'));
        }

        if ($role !== null) {
            try {
                $this->em->remove($role);
            } catch (\Throwable $e) {
                error_log('AdminRoleController delete error: ' . $e->getMessage());
            }
        }

        $_SESSION['flash_success'] = $this->translator->trans('admin.modules.roles.success_deleted');
        return $this->redirect(route('admin.roles'));
    }

    public function edit(Psr7Request $request): Psr7Response
    {
        $uri = $request->getUri()?->getPath() ?? '';
        preg_match('#/roles/edit/(\d+)#', $uri, $matches);
        $roleId = isset($matches[1]) ? (int)$matches[1] : (int)($request->getQueryParams()['id'] ?? 1);

        $role = $this->em->find(Role::class, $roleId);
        $roleSlug = $role?->slug ?? '';
        $translatedKey = 'admin.modules.roles.' . $roleSlug;
        $roleName = ($roleSlug !== '' && $this->translator->has($translatedKey))
            ? $this->translator->trans($translatedKey)
            : ($role?->name ?? $this->translator->trans('admin.modules.roles.custom_role'));

        $rolePerms = $this->em->findBy(RolePermission::class, ['role_id' => $roleId]);
        $activePermissions = [];
        foreach ($rolePerms as $rp) {
            if ($rp->permission !== '') {
                $activePermissions[] = $rp->permission;
            } elseif ($rp->permission_id > 0) {
                $p = $this->em->find(Permission::class, $rp->permission_id);
                if ($p !== null && $p->slug !== '') {
                    $activePermissions[] = $p->slug;
                }
            }
        }

        $html = $this->view->render('admin/roles/edit', [
            'pageTitle' => $this->translator->trans('admin.modules.roles.permissions_for', ['role' => $roleName]),
            'activeRoute' => 'roles',
            'roleId' => $roleId,
            'roleName' => $roleName,
            'role' => $role,
            'activePermissions' => $activePermissions,
            'permissionGroups' => $this->getPermissionGroups(),
            'success' => null,
            'error' => null,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody() ?? [];
        $roleId = (int)($body['role_id'] ?? 1);
        $name = trim((string)($body['name'] ?? ''));
        $description = trim((string)($body['description'] ?? ''));
        $badgeText = trim((string)($body['badge_text'] ?? ($name !== '' ? mb_strtoupper($name, 'UTF-8') : '')));
        $badgeCss = trim((string)($body['badge_css'] ?? 'bg-brand-600/15 text-brand-400 border-brand-600/30'));
        $selectedPerms = (array)($body['permissions'] ?? []);

        $role = $this->em->find(Role::class, $roleId);
        if ($role !== null && $name !== '') {
            $role->name = $name;
            $role->description = $description;
            $role->badge = json_encode(['text' => $badgeText, 'css' => $badgeCss]);
            $role->updated_at = date('Y-m-d H:i:s');
            try {
                $this->em->persist($role);
            } catch (\Throwable $e) {
                error_log('AdminRoleController store role error: ' . $e->getMessage());
            }
        }

        try {
            $existingRolePerms = $this->em->findBy(RolePermission::class, ['role_id' => $roleId]);
            foreach ($existingRolePerms as $oldPerm) {
                $this->em->remove($oldPerm);
            }

            foreach ($selectedPerms as $permSlug) {
                $slugStr = trim((string)$permSlug);
                if ($slugStr === '') {
                    continue;
                }

                $perm = $this->em->findOneBy(Permission::class, ['slug' => $slugStr]);
                if ($perm === null) {
                    $perm = new Permission();
                    $perm->name = $slugStr;
                    $perm->slug = $slugStr;
                    $perm->description = '';
                    $this->em->persist($perm);
                }

                $rp = new RolePermission();
                $rp->role_id = $roleId;
                $rp->permission_id = $perm->id ?? 0;
                $rp->permission = $slugStr;
                $this->em->persist($rp);
            }
        } catch (\Throwable $e) {
            error_log('AdminRoleController store perms error: ' . $e->getMessage());
        }

        $_SESSION['flash_success'] = $this->translator->trans('admin.modules.roles.success_updated');
        return $this->redirect(route('admin.roles'));
    }

    private function getRolesList(): array
    {
        $systemIds = [1, 2, 5, 6, 7];

        $dbRoles = $this->em->findAll(Role::class, [], ['id' => 'ASC']);
        if (empty($dbRoles)) {
            $this->seedInitialRoles();
            $dbRoles = $this->em->findAll(Role::class, [], ['id' => 'ASC']);
        }

        $list = [];
        foreach ($dbRoles as $role) {
            $users = $this->em->findBy(User::class, ['role_id' => $role->id]);

            $translatedNameKey = 'admin.modules.roles.' . $role->slug;
            $translatedDescKey = 'admin.modules.roles.desc_' . $role->slug;

            $displayName = $this->translator->has($translatedNameKey) ? $this->translator->trans($translatedNameKey) : $role->name;
            $displayDesc = $this->translator->has($translatedDescKey) ? $this->translator->trans($translatedDescKey) : ($role->description ?? '');

            $isSys = isset($role->is_system) ? (bool)$role->is_system : in_array((int)$role->id, $systemIds, true);

            $list[] = [
                'id' => $role->id,
                'name' => $displayName,
                'slug' => $role->slug,
                'description' => $displayDesc,
                'users_count' => count($users),
                'is_system' => $isSys,
                'badge' => $role->getBadgeData(),
            ];
        }

        return $list;
    }

    private function seedInitialRoles(): void
    {
        $initial = [
            ['id' => 1, 'name' => 'Super Administrator', 'slug' => 'super_admin', 'description' => '', 'is_system' => true, 'badge' => json_encode(['text' => 'SÜPER YÖNETİCİ', 'css' => 'bg-rose-500/15 text-rose-400 border-rose-500/30'])],
            ['id' => 2, 'name' => 'Administrator', 'slug' => 'admin', 'description' => '', 'is_system' => true, 'badge' => json_encode(['text' => 'YÖNETİCİ', 'css' => 'bg-brand-600/15 text-brand-400 border-brand-600/30'])],
            ['id' => 3, 'name' => 'Moderator', 'slug' => 'moderator', 'description' => '', 'is_system' => false, 'badge' => json_encode(['text' => 'MODERATÖR', 'css' => 'bg-amber-500/15 text-amber-400 border-amber-500/30'])],
            ['id' => 4, 'name' => 'VIP Member', 'slug' => 'vip_member', 'description' => '', 'is_system' => false, 'badge' => json_encode(['text' => 'VIP ÜYE', 'css' => 'bg-purple-500/15 text-purple-400 border-purple-500/30'])],
            ['id' => 5, 'name' => 'Member', 'slug' => 'member', 'description' => '', 'is_system' => true, 'badge' => json_encode(['text' => 'KAYITLI ÜYE', 'css' => 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30'])],
            ['id' => 6, 'name' => 'Banned', 'slug' => 'banned', 'description' => '', 'is_system' => true, 'badge' => json_encode(['text' => 'YASAKLI', 'css' => 'bg-slate-500/15 text-slate-400 border-slate-500/30'])],
            ['id' => 7, 'name' => 'Guest', 'slug' => 'guest', 'description' => '', 'is_system' => true, 'badge' => json_encode(['text' => 'ZİYARETÇİ', 'css' => 'bg-blue-500/15 text-blue-400 border-blue-500/30'])],
        ];

        foreach ($initial as $item) {
            $role = new Role();
            $role->id = $item['id'];
            $role->name = $item['name'];
            $role->slug = $item['slug'];
            $role->description = $item['description'];
            $role->is_system = $item['is_system'];
            $role->badge = $item['badge'];
            try {
                $this->em->persist($role);
            } catch (\Throwable $e) {
                error_log('AdminRoleController seed role error: ' . $e->getMessage());
            }
        }
    }

    private function getPermissionGroups(): array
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
                    'admin.access' => $this->translator->trans('permissions.system.admin_access'),
                    'settings.view' => $this->translator->trans('permissions.system.settings_view'),
                    'settings.edit' => $this->translator->trans('permissions.system.settings_edit'),
                    'system.logs' => $this->translator->trans('permissions.system.logs'),
                    'system.backups' => $this->translator->trans('permissions.system.backups'),
                ],
            ],
        ];
    }

    private function redirect(string $url): Psr7Response
    {
        return new Psr7Response(302, ['Location' => $url], '');
    }
}
