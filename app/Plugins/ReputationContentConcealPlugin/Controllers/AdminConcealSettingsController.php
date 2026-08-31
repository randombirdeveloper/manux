<?php

declare(strict_types=1);

namespace App\Plugins\ReputationContentConcealPlugin\Controllers;

use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class AdminConcealSettingsController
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
        $defaultMinScore = (int)$this->settings->getSetting('conceal_default_min_score', 50);

        $form = FormBuilder::create(route('admin.conceal.settings.update'), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->number('conceal_default_min_score', [
                'label' => $this->translator->trans('plugins.reputation_conceal.default_min_score'),
                'value' => (string)$defaultMinScore,
                'help' => $this->translator->trans('plugins.reputation_conceal.default_min_score_help'),
            ]);

        $html = $this->view->render('admin/conceal/settings', [
            'pageTitle' => $this->translator->trans('plugins.reputation_conceal.admin_title'),
            'activeRoute' => 'conceal',
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $this->settings->setSetting('conceal_default_min_score', max(1, (int)($body['conceal_default_min_score'] ?? 50)));

        return new Psr7Response(302, ['Location' => route('admin.conceal.settings')]);
    }
}
