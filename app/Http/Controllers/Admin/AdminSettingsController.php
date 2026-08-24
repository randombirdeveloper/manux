<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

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

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?SettingsSchemaManager $settingsSchemaManager = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
        $this->settingsSchemaManager = $settingsSchemaManager ?? new SettingsSchemaManager();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $schema = $this->settingsSchemaManager->getSchema();

        $html = $this->view->render('admin/settings', [
            'pageTitle' => $this->translator->trans('admin.modules.settings.title'),
            'activeRoute' => 'settings',
            'schema' => $schema,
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
            $html = $this->view->render('admin/settings', [
                'pageTitle' => $this->translator->trans('admin.modules.settings.title'),
                'activeRoute' => 'settings',
                'schema' => $schema,
                'errorMessage' => 'Özel 404 sayfası ve sistem ayarlarını düzenlemek için Super Admin yetkisi gereklidir.',
            ], 'layouts/admin');
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $this->settingsSchemaManager->saveSettings($settingsData);
        $schema = $this->settingsSchemaManager->getSchema();

        $html = $this->view->render('admin/settings', [
            'pageTitle' => $this->translator->trans('admin.modules.settings.title'),
            'activeRoute' => 'settings',
            'schema' => $schema,
            'successMessage' => $this->translator->trans('admin.modules.settings.saved_success'),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
