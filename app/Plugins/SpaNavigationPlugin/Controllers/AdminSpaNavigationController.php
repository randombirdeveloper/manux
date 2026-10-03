<?php

declare(strict_types=1);

namespace App\Plugins\SpaNavigationPlugin\Controllers;

use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class AdminSpaNavigationController
{
    private TemplateEngine $view;
    private Translator $translator;
    private SettingsSchemaManager $settings;

    public function __construct(
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?SettingsSchemaManager $settings = null
    ) {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->settings = $settings ?? new SettingsSchemaManager();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $enabled = (bool)$this->settings->getSetting('spa_navigation_enabled', true);
        $adminEnabled = (bool)$this->settings->getSetting('spa_navigation_admin_enabled', true);
        $engine = (string)$this->settings->getSetting('spa_navigation_engine', 'turbo');

        $engineOptions = [
            'turbo' => 'Turbo Drive (Hotwire)',
            'htmx' => 'HTMX Boost Navigation',
        ];

        $form = FormBuilder::create(route('admin.spa.update'), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->toggle('spa_navigation_enabled', [
                'label' => $this->translator->trans('plugins.spa_navigation.enable_toggle'),
                'checked' => $enabled,
                'help' => $this->translator->trans('plugins.spa_navigation.toggle_help'),
            ])
            ->toggle('spa_navigation_admin_enabled', [
                'label' => $this->translator->trans('plugins.spa_navigation.admin_enable_toggle'),
                'checked' => $adminEnabled,
                'help' => $this->translator->trans('plugins.spa_navigation.admin_toggle_help'),
            ])
            ->select('spa_navigation_engine', $engineOptions, [
                'label' => $this->translator->trans('plugins.spa_navigation.engine_type'),
                'value' => $engine,
            ]);

        $html = $this->view->render('admin/spa/index', [
            'pageTitle' => $this->translator->trans('plugins.spa_navigation.admin_title'),
            'activeRoute' => 'spa_navigation',
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $this->settings->setSetting('spa_navigation_enabled', !empty($body['spa_navigation_enabled']));
        $this->settings->setSetting('spa_navigation_admin_enabled', !empty($body['spa_navigation_admin_enabled']));
        $this->settings->setSetting('spa_navigation_engine', (string)($body['spa_navigation_engine'] ?? 'turbo'));

        return new Psr7Response(302, ['Location' => route('admin.spa')]);
    }
}
