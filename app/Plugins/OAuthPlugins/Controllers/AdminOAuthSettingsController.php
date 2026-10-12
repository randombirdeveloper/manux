<?php

declare(strict_types=1);

namespace App\Plugins\OAuthPlugins\Controllers;

use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class AdminOAuthSettingsController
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

    public function index(Psr7Request $request, string $provider): Psr7Response
    {
        $providerKey = strtolower(trim($provider));
        $clientId = (string)$this->settings->getSetting("oauth_{$providerKey}_client_id", '');
        $clientSecret = (string)$this->settings->getSetting("oauth_{$providerKey}_client_secret", '');
        $enabled = (bool)$this->settings->getSetting("oauth_{$providerKey}_enabled", true);
        $redirectUri = site_url("/auth/{$providerKey}/callback");

        $form = FormBuilder::create(route('admin.oauth.settings.update', ['provider' => $providerKey]), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->toggle("oauth_{$providerKey}_enabled", [
                'label' => $this->translator->trans('plugins.oauth.enable_provider', ['provider' => ucfirst($providerKey)]),
                'checked' => $enabled,
            ])
            ->text("oauth_{$providerKey}_client_id", [
                'label' => $this->translator->trans('plugins.oauth.client_id'),
                'value' => $clientId,
                'required' => true,
            ])
            ->password("oauth_{$providerKey}_client_secret", [
                'label' => $this->translator->trans('plugins.oauth.client_secret'),
                'value' => $clientSecret,
                'required' => true,
            ])
            ->text('redirect_uri_display', [
                'label' => $this->translator->trans('plugins.oauth.redirect_uri'),
                'value' => $redirectUri,
                'class' => 'opacity-70 cursor-not-allowed font-mono text-xs',
                'help' => $this->translator->trans('plugins.oauth.redirect_uri_help'),
            ]);

        $html = $this->view->render('admin/oauth/settings', [
            'pageTitle' => $this->translator->trans('plugins.oauth.admin_title', ['provider' => ucfirst($providerKey)]),
            'activeRoute' => "oauth_{$providerKey}",
            'provider' => $providerKey,
            'formHtml' => $form->render(),
            'redirectUri' => $redirectUri,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request, string $provider): Psr7Response
    {
        $providerKey = strtolower(trim($provider));
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $this->settings->setSetting("oauth_{$providerKey}_enabled", !empty($body["oauth_{$providerKey}_enabled"]));
        $this->settings->setSetting("oauth_{$providerKey}_client_id", trim((string)($body["oauth_{$providerKey}_client_id"] ?? '')));
        $this->settings->setSetting("oauth_{$providerKey}_client_secret", trim((string)($body["oauth_{$providerKey}_client_secret"] ?? '')));

        return new Psr7Response(302, ['Location' => route('admin.oauth.settings', ['provider' => $providerKey])]);
    }
}
