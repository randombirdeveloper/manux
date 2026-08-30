<?php

declare(strict_types=1);

namespace App\Plugins\MyAnimeListPlugin\Controllers;

use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class AdminMalController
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
        $clientId = (string)$this->settings->getSetting('mal_client_id', '');
        $clientSecret = (string)$this->settings->getSetting('mal_client_secret', '');
        $syncFrequency = (int)$this->settings->getSetting('mal_sync_hours', 24);
        $showSidebar = (bool)$this->settings->getSetting('mal_show_sidebar', true);
        $showTabs = (bool)$this->settings->getSetting('mal_show_tabs', true);

        $form = FormBuilder::create(route('admin.mal.update'), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->text('mal_client_id', [
                'label' => $this->translator->trans('plugins.mal.client_id'),
                'value' => $clientId,
            ])
            ->password('mal_client_secret', [
                'label' => $this->translator->trans('plugins.mal.client_secret'),
                'value' => $clientSecret,
            ])
            ->number('mal_sync_hours', [
                'label' => $this->translator->trans('plugins.mal.sync_frequency_hours'),
                'value' => (string)$syncFrequency,
                'help' => $this->translator->trans('plugins.mal.sync_help'),
            ])
            ->toggle('mal_show_sidebar', [
                'label' => $this->translator->trans('plugins.mal.enable_sidebar_widget'),
                'checked' => $showSidebar,
            ])
            ->toggle('mal_show_tabs', [
                'label' => $this->translator->trans('plugins.mal.enable_profile_tab'),
                'checked' => $showTabs,
            ]);

        $html = $this->view->render('admin/mal/index', [
            'pageTitle' => $this->translator->trans('plugins.mal.admin_title'),
            'activeRoute' => 'mal',
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $this->settings->setSetting('mal_client_id', trim((string)($body['mal_client_id'] ?? '')));
        $this->settings->setSetting('mal_client_secret', trim((string)($body['mal_client_secret'] ?? '')));
        $this->settings->setSetting('mal_sync_hours', max(1, (int)($body['mal_sync_hours'] ?? 24)));
        $this->settings->setSetting('mal_show_sidebar', !empty($body['mal_show_sidebar']));
        $this->settings->setSetting('mal_show_tabs', !empty($body['mal_show_tabs']));

        return new Psr7Response(302, ['Location' => route('admin.mal')]);
    }
}
