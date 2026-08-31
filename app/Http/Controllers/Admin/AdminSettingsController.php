<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Role;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class AdminSettingsController
{
    private TemplateEngine $view;
    private Translator $translator;
    private SettingsSchemaManager $settingsSchemaManager;
    private EntityStoreInterface $em;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?SettingsSchemaManager $settingsSchemaManager = null, ?EntityStoreInterface $em = null)
    {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->settingsSchemaManager = $settingsSchemaManager ?? app(SettingsSchemaManager::class);
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    private function getRolesOptions(): array
    {
        $options = [];
        $roles = $this->em->findAll(Role::class, [], ['id' => 'ASC']);
        foreach ($roles as $role) {
            $transKey = 'admin.modules.roles.' . $role->slug;
            $name = $this->translator->has($transKey) ? $this->translator->trans($transKey) : $role->name;
            $options[$role->id] = $name;
        }

        return $options;
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $schema = $this->settingsSchemaManager->getSchema();

        $html = $this->view->render('admin/settings/index', [
            'pageTitle' => $this->translator->trans('admin.modules.settings.title'),
            'activeRoute' => 'settings',
            'schema' => $schema,
            'rolesOptions' => $this->getRolesOptions(),
            'successMessage' => null,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $settingsData = (isset($body['settings']) && is_array($body['settings'])) ? $body['settings'] : $body;
        $userId = (int)($request->getAttribute('user_id') ?? $body['user_id'] ?? 1);

        if (!\App\Security\SuperAdminGuard::isSuperAdmin($userId)) {
            $schema = $this->settingsSchemaManager->getSchema();
            $html = $this->view->render('admin/settings/index', [
                'pageTitle' => $this->translator->trans('admin.modules.settings.title'),
                'activeRoute' => 'settings',
                'schema' => $schema,
                'rolesOptions' => $this->getRolesOptions(),
                'errorMessage' => $this->translator->trans('admin.modules.settings.super_admin_required'),
            ], 'layouts/admin');
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $this->settingsSchemaManager->saveSettings($settingsData);

        $defMemberRoleId = isset($settingsData['default_member_role_id']) ? (int)$settingsData['default_member_role_id'] : null;
        $defGuestRoleId = isset($settingsData['default_guest_role_id']) ? (int)$settingsData['default_guest_role_id'] : null;
        $defBannedRoleId = isset($settingsData['default_banned_role_id']) ? (int)$settingsData['default_banned_role_id'] : null;

        $defaultRoleIds = array_filter([$defMemberRoleId, $defGuestRoleId, $defBannedRoleId]);

        if (!empty($defaultRoleIds)) {
            $roles = $this->em->findAll(Role::class);
            foreach ($roles as $role) {
                $isMatch = in_array((int)$role->id, $defaultRoleIds, true);
                if ((bool)$role->is_default !== $isMatch) {
                    $role->is_default = $isMatch;
                    $this->em->persist($role);
                }
            }
            $this->em->flush();
        }

        $schema = $this->settingsSchemaManager->getSchema();

        $html = $this->view->render('admin/settings/index', [
            'pageTitle' => $this->translator->trans('admin.modules.settings.title'),
            'activeRoute' => 'settings',
            'schema' => $schema,
            'rolesOptions' => $this->getRolesOptions(),
            'successMessage' => $this->translator->trans('admin.modules.settings.saved_success'),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
