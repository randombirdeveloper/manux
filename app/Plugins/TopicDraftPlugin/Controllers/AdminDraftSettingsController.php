<?php

declare(strict_types=1);

namespace App\Plugins\TopicDraftPlugin\Controllers;

use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class AdminDraftSettingsController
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
        $driver = (string)$this->settings->getSetting('draft_storage_driver', 'database');
        $intervalSec = (int)$this->settings->getSetting('draft_autosave_interval_sec', 15);

        $driverOptions = [
            'database' => $this->translator->trans('plugins.topic_draft.storage_database'),
            'local_storage' => $this->translator->trans('plugins.topic_draft.storage_local_storage'),
        ];

        $form = FormBuilder::create(route('admin.drafts.settings.update'), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->select('draft_storage_driver', $driverOptions, [
                'label' => $this->translator->trans('plugins.topic_draft.storage_driver'),
                'value' => $driver,
                'help' => $this->translator->trans('plugins.topic_draft.storage_driver_help'),
            ])
            ->number('draft_autosave_interval_sec', [
                'label' => $this->translator->trans('plugins.topic_draft.autosave_interval'),
                'value' => (string)$intervalSec,
                'help' => $this->translator->trans('plugins.topic_draft.autosave_interval_help'),
            ]);

        $html = $this->view->render('admin/drafts/settings', [
            'pageTitle' => $this->translator->trans('plugins.topic_draft.admin_title'),
            'activeRoute' => 'drafts',
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $this->settings->setSetting('draft_storage_driver', (string)($body['draft_storage_driver'] ?? 'database'));
        $this->settings->setSetting('draft_autosave_interval_sec', max(5, (int)($body['draft_autosave_interval_sec'] ?? 15)));

        return new Psr7Response(302, ['Location' => route('admin.drafts.settings')]);
    }
}
