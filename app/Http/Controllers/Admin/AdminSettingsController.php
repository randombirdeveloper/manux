<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Settings\SettingService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Security\SuperAdminGuard;

class AdminSettingsController extends AbstractAdminController
{
    public function __construct(
        private readonly SettingService $settingService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $schema = $this->settingService->getSchema();

        return $this->render('admin/settings/index', [
            'pageTitle' => $this->trans('admin.modules.settings.title'),
            'activeRoute' => 'settings',
            'schema' => $schema,
            'rolesOptions' => $this->settingService->getRolesOptions(),
            'successMessage' => null,
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $settingsData = (isset($body['settings']) && is_array($body['settings'])) ? $body['settings'] : $body;
        $userId = $this->getAuthenticatedUserId($request);
        $roleId = $this->getAuthenticatedRoleId($request);

        if (!SuperAdminGuard::isSuperAdmin($userId, $roleId)) {
            $schema = $this->settingService->getSchema();
            return $this->responder->html('admin/settings/index', [
                'pageTitle' => $this->trans('admin.modules.settings.title'),
                'activeRoute' => 'settings',
                'schema' => $schema,
                'rolesOptions' => $this->settingService->getRolesOptions(),
                'errorMessage' => $this->trans('admin.modules.settings.super_admin_required'),
            ], 403);
        }

        $this->settingService->saveSettings($settingsData);

        $schema = $this->settingService->getSchema();

        return $this->render('admin/settings/index', [
            'pageTitle' => $this->trans('admin.modules.settings.title'),
            'activeRoute' => 'settings',
            'schema' => $schema,
            'rolesOptions' => $this->settingService->getRolesOptions(),
            'successMessage' => $this->trans('admin.modules.settings.saved_success'),
        ]);
    }
}
