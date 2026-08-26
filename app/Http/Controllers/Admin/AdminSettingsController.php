<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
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
    private EntityManager $em;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?SettingsSchemaManager $settingsSchemaManager = null, ?EntityManager $em = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
        $this->settingsSchemaManager = $settingsSchemaManager ?? new SettingsSchemaManager();
        $this->em = $em ?? new EntityManager();
    }

    private function getRolesOptions(): array
    {
        $options = [];
        try {
            $roles = $this->em->findAll(Role::class, [], ['id' => 'ASC']);
            foreach ($roles as $role) {
                $transKey = 'admin.modules.roles.' . $role->slug;
                $name = $this->translator->has($transKey) ? $this->translator->trans($transKey) : $role->name;
                $options[$role->id] = $name;
            }
        } catch (\Throwable) {
        }

        if (empty($options)) {
            $options = [
                1 => $this->translator->trans('admin.modules.roles.super_admin'),
                2 => $this->translator->trans('admin.modules.roles.admin'),
                3 => $this->translator->trans('admin.modules.roles.moderator'),
                5 => $this->translator->trans('admin.modules.roles.member'),
                7 => $this->translator->trans('admin.modules.roles.guest'),
            ];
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
        $body = $request->getParsedBody() ?? [];
        $settingsData = $body['settings'] ?? $body;
        $userId = $request->getAttribute('user_id') ?? $body['user_id'] ?? 1;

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

        if (isset($settingsData['default_member_role_id'])) {
            $defRoleId = (int)$settingsData['default_member_role_id'];
            try {
                $roles = $this->em->findAll(Role::class);
                foreach ($roles as $role) {
                    $isMatch = ($role->id === $defRoleId);
                    if ($role->is_default !== $isMatch) {
                        $role->is_default = $isMatch;
                        $this->em->persist($role);
                    }
                }
            } catch (\Throwable) {
            }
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
