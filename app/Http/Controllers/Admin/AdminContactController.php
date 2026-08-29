<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class AdminContactController
{
    private TemplateEngine $view;
    private Translator $translator;
    private SettingsSchemaManager $settingsManager;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?SettingsSchemaManager $settingsManager = null)
    {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->settingsManager = $settingsManager ?? app(SettingsSchemaManager::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $contactData = [
            'email' => (string)$this->settingsManager->getSetting('contact_email', 'support@manux.local'),
            'phone' => (string)$this->settingsManager->getSetting('contact_phone', '+90 (212) 555-0199'),
            'address' => (string)$this->settingsManager->getSetting('contact_address', 'Teknopark Istanbul, Block B No:402, Istanbul / Turkey'),
            'hours' => (string)$this->settingsManager->getSetting('contact_hours', 'Mon-Fri: 09:00 - 18:00 (GMT+3)'),
        ];

        $html = $this->view->render('admin/contact/index', [
            'pageTitle' => $this->translator->trans('admin.modules.contact.title'),
            'activeRoute' => 'contact',
            'contact' => $contactData,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $settings = [
            'contact_email' => (string)($body['email'] ?? ''),
            'contact_phone' => (string)($body['phone'] ?? ''),
            'contact_address' => (string)($body['address'] ?? ''),
            'contact_hours' => (string)($body['hours'] ?? ''),
        ];

        $this->settingsManager->saveSettings($settings);

        return new Psr7Response(302, ['Location' => route('admin.contact')]);
    }
}
