<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Roles\BadgeDesignParser;
use App\Application\Admin\Roles\PermissionCatalogService;
use App\Application\Admin\Roles\RoleCommandService;
use App\Application\Admin\Roles\RoleQueryService;
use App\Application\Admin\Roles\RoleTablePresenter;
use App\Domain\Entities\Role;
use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;

class AdminRoleController extends AbstractAdminController
{
    public function __construct(
        private readonly RoleCommandService $commandService,
        private readonly RoleQueryService $queryService,
        private readonly SettingsSchemaManager $settingsSchemaManager,
        private readonly BadgeDesignParser $badgeParser,
        private readonly PermissionCatalogService $permissionCatalog,
        private readonly RoleTablePresenter $tablePresenter,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $roles = $this->getRolesList();

        $rolesBySlug = [];
        $rolesById = [];
        foreach ($roles as $r) {
            $id = (int)$r['id'];
            $slugKey = (string)($r['slug'] ?? ($r['code'] ?? ''));
            $rolesById[$id] = $slugKey;
            if ($slugKey !== '') {
                $rolesBySlug[$slugKey] = $id;
            }
        }

        $rawMemberId = (int)$this->settingsSchemaManager->getSetting('default_member_role_id', 0);
        $rawGuestId = (int)$this->settingsSchemaManager->getSetting('default_guest_role_id', 0);
        $rawBannedId = (int)$this->settingsSchemaManager->getSetting('default_banned_role_id', 0);

        $defaultMemberRoleId = ($rawMemberId > 0 && isset($rolesById[$rawMemberId]))
            ? $rawMemberId
            : ($rolesBySlug['member'] ?? $rawMemberId);

        $defaultGuestRoleId = ($rawGuestId > 0 && isset($rolesById[$rawGuestId]))
            ? $rawGuestId
            : ($rolesBySlug['guest'] ?? $rawGuestId);

        $defaultBannedRoleId = ($rawBannedId > 0 && isset($rolesById[$rawBannedId]))
            ? $rawBannedId
            : ($rolesBySlug['banned'] ?? $rawBannedId);

        $perPage = (int)($request->getQueryParams()['per_page'] ?? 10);
        $page = (int)($request->getQueryParams()['page'] ?? 1);

        $rolesTable = $this->tablePresenter->buildTable(
            $roles,
            $defaultMemberRoleId,
            $defaultGuestRoleId,
            $defaultBannedRoleId,
            $perPage,
            $page
        );

        return $this->render('admin/roles/index', [
            'pageTitle' => $this->trans('admin.modules.roles.title'),
            'activeRoute' => 'roles',
            'rolesTable' => $rolesTable,
            'rolesCount' => count($roles),
            'customRolesCount' => count(array_filter($roles, fn ($r) => empty($r['is_system']))),
        ]);
    }

    public function create(Psr7Request $request): Psr7Response
    {
        if ($request->getMethod() === 'GET') {
            $createForm = FormBuilder::create(route('admin.roles.create'), 'POST')
                ->setWrapForm(false)
                ->text('name', ['label' => $this->trans('admin.modules.roles.role_name'), 'placeholder' => $this->trans('admin.modules.roles.name_placeholder'), 'required' => true, 'icon' => 'fa-user-tag'])
                ->text('badge_text', ['label' => $this->trans('admin.modules.roles.badge_text'), 'placeholder' => $this->trans('admin.modules.roles.badge_text_placeholder'), 'icon' => 'fa-id-badge'])
                ->textarea('description', ['label' => $this->trans('admin.modules.roles.role_description'), 'placeholder' => $this->trans('admin.modules.roles.description_placeholder'), 'rows' => 3])
                ->number('max_dm_messages', ['label' => $this->trans('admin.modules.roles.max_dm_messages'), 'value' => 100, 'icon' => 'fa-envelope'])
                ->number('max_dm_conversations', ['label' => $this->trans('admin.modules.roles.max_dm_conversations'), 'value' => 20, 'icon' => 'fa-comments']);

            return $this->render('admin/roles/add', [
                'pageTitle' => $this->trans('admin.modules.roles.create_role'),
                'activeRoute' => 'roles',
                'formHtml' => $createForm->renderFieldsOnly(),
            ]);
        }

        $body = $this->getRequestBody($request);
        $name = trim((string)($body['name'] ?? ''));
        $description = trim((string)($body['description'] ?? ''));
        $badgeDesign = $this->badgeParser->parse($body, $name);

        if ($name === '') {
            $this->flashError($this->trans('admin.modules.roles.validation_name_required'));
            return $this->redirect(route('admin.roles.create'));
        }

        try {
            $maxMsgs = (int)($body['max_dm_messages'] ?? 100);
            $maxConvs = (int)($body['max_dm_conversations'] ?? 20);
            $this->commandService->createRoleWithBadge($name, $description, $badgeDesign->toJson(), $maxMsgs, $maxConvs);
        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $this->flashError($this->trans('errors.internal_error'));
            return $this->redirect(route('admin.roles.create'));
        }

        $this->flashSuccess($this->trans('admin.modules.roles.success_created'));
        return $this->redirect(route('admin.roles'));
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $roleId = (int)($body['role_id'] ?? 0);
        $name = trim((string)($body['name'] ?? ''));
        $description = trim((string)($body['description'] ?? ''));
        $badgeDesign = $this->badgeParser->parse($body, $name);

        if ($roleId <= 0 || $name === '') {
            $this->flashError($this->trans('admin.modules.roles.validation_name_required'));
            return $this->redirect(route('admin.roles'));
        }

        $role = $this->queryService->getRoleById($roleId);
        if (!$role instanceof Role) {
            $this->flashError($this->trans('errors.validation_failed'));
            return $this->redirect(route('admin.roles'));
        }

        try {
            $maxMsgs = isset($body['max_dm_messages']) ? (int)$body['max_dm_messages'] : null;
            $maxConvs = isset($body['max_dm_conversations']) ? (int)$body['max_dm_conversations'] : null;
            $this->commandService->updateRole($roleId, $name, $description, $badgeDesign->toJson(), $maxMsgs, $maxConvs);
        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $this->flashError($this->trans('errors.internal_error'));
            return $this->redirect(route('admin.roles'));
        }

        $this->flashSuccess($this->trans('admin.modules.roles.success_updated'));
        return $this->redirect(route('admin.roles'));
    }

    public function delete(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $roleId = $id ?? (int)($request->getAttribute('id') ?? 0);
        if ($roleId <= 0) {
            $uri = $request->getUri()->getPath();
            preg_match('#/(\d+)(?:\?.*)?$#', $uri, $matches);
            $roleId = isset($matches[1]) ? (int)$matches[1] : 0;
        }

        $role = $this->queryService->getRoleById($roleId);
        if ($role instanceof Role && !empty($role->is_system)) {
            $this->flashError($this->trans('admin.modules.roles.cannot_delete_system_role'));
            return $this->redirect(route('admin.roles'));
        }

        if (!$role instanceof Role) {
            $this->flashError($this->trans('errors.validation_failed'));
            return $this->redirect(route('admin.roles'));
        }

        if (!$this->commandService->deleteRole($roleId)) {
            $this->flashError($this->trans('errors.internal_error'));
            return $this->redirect(route('admin.roles'));
        }

        $this->flashSuccess($this->trans('admin.modules.roles.success_deleted'));
        return $this->redirect(route('admin.roles'));
    }

    public function edit(Psr7Request $request, ?int $id = null): Psr7Response
    {
        $roleId = $id ?? (int)($request->getAttribute('id') ?? 0);
        if ($roleId <= 0) {
            $uri = $request->getUri()->getPath();
            preg_match('#/(\d+)(?:\?.*)?$#', $uri, $matches);
            $roleId = isset($matches[1]) ? (int)$matches[1] : (int)($request->getQueryParams()['id'] ?? 1);
        }

        $role = $this->queryService->getRoleById($roleId);
        $roleName = ($role instanceof Role)
            ? $this->trans((string)$role->name)
            : $this->trans('admin.modules.roles.custom_role');

        $activePermissions = $this->queryService->getActivePermissionsForRole($roleId);

        return $this->render('admin/roles/edit', [
            'pageTitle' => $this->trans('admin.modules.roles.permissions_for', ['role' => $roleName]),
            'activeRoute' => 'roles',
            'roleId' => $roleId,
            'roleName' => $roleName,
            'role' => $role,
            'activePermissions' => $activePermissions,
            'permissionGroups' => $this->permissionCatalog->getPermissionGroups(),
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $roleId = (int)($body['role_id'] ?? 0);
        $selectedPermissions = (array)($body['permissions'] ?? []);
        $role = $this->queryService->getRoleById($roleId);

        if (!$role instanceof Role) {
            $this->flashError($this->trans('errors.validation_failed'));
            return $this->redirect(route('admin.roles'));
        }

        $permissionSlugs = array_values(array_unique(array_filter(array_map(static fn (mixed $permission): string => trim((string)$permission), $selectedPermissions))));

        try {
            $this->commandService->updateRolePermissions($roleId, $permissionSlugs, $this->getAuthenticatedUserId($request));
            if (isset($body['max_dm_messages']) || isset($body['max_dm_conversations'])) {
                $name = trim((string)($body['name'] ?? $role->name));
                $desc = trim((string)($body['description'] ?? $role->description));
                $badgeJson = $this->badgeParser->parse($body, $name)->toJson();
                $maxMsgs = isset($body['max_dm_messages']) ? (int)$body['max_dm_messages'] : null;
                $maxConvs = isset($body['max_dm_conversations']) ? (int)$body['max_dm_conversations'] : null;
                $this->commandService->updateRole($roleId, $name, $desc, $badgeJson, $maxMsgs, $maxConvs);
            }
        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $this->flashError($this->trans('errors.internal_error'));
            return $this->redirect(route('admin.roles'));
        }

        $this->flashSuccess($this->trans('admin.modules.roles.success_updated'));
        return $this->redirect(route('admin.roles'));
    }

    private function getRolesList(): array
    {
        $roles = $this->queryService->getAllRoles();
        $list = [];

        foreach ($roles as $role) {
            if ($role instanceof Role) {
                $code = !empty($role->code) ? $role->code : ($role->slug === 'admin' ? 'administrator' : $role->slug);
                $seedNameKey = 'seed.roles.' . $code . '.name';
                $seedDescKey = 'seed.roles.' . $code . '.description';
                $seedName = $this->trans($seedNameKey);
                $seedDesc = $this->trans($seedDescKey);

                $displayName = $this->trans((string)$role->name);
                if ($seedName !== $seedNameKey && ($role->is_system || str_starts_with((string)$role->name, 'seed.') || $role->code === 'member')) {
                    $displayName = $seedName;
                }
                $displayDescription = !empty($role->description) ? $this->trans((string)$role->description) : '';
                if ($seedDesc !== $seedDescKey && ($role->is_system || str_starts_with((string)$role->description, 'seed.') || $role->code === 'member')) {
                    $displayDescription = $seedDesc;
                }
                $badge = $role->getBadgeData();
                if (!empty($badge['text'])) {
                    $badge['text'] = $this->trans((string)$badge['text']);
                }

                $list[] = [
                    'id' => $role->id,
                    'name' => $displayName,
                    'slug' => $role->slug,
                    'description' => $displayDescription,
                    'users_count' => $this->queryService->getUserCountForRole((int)$role->id),
                    'is_system' => $role->is_system,
                    'badge' => $badge,
                ];
            }
        }

        return $list;
    }
}
