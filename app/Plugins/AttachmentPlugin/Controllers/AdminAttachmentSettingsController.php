<?php

declare(strict_types=1);

namespace App\Plugins\AttachmentPlugin\Controllers;

use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class AdminAttachmentSettingsController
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
        $maxSizeMb = (int)$this->settings->getSetting('attachment_max_size_mb', 10);
        $allowedExts = (string)$this->settings->getSetting('attachment_allowed_exts', 'png,jpg,jpeg,webp,gif,pdf,zip,txt');
        $maxPerPost = (int)$this->settings->getSetting('attachment_max_per_post', 5);

        $form = FormBuilder::create(route('admin.attachments.settings.update'), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->number('attachment_max_size_mb', [
                'label' => $this->translator->trans('plugins.attachment.max_file_size_mb'),
                'value' => (string)$maxSizeMb,
                'required' => true,
            ])
            ->text('attachment_allowed_exts', [
                'label' => $this->translator->trans('plugins.attachment.allowed_extensions'),
                'value' => $allowedExts,
                'help' => $this->translator->trans('plugins.attachment.allowed_extensions_help'),
            ])
            ->number('attachment_max_per_post', [
                'label' => $this->translator->trans('plugins.attachment.max_per_post'),
                'value' => (string)$maxPerPost,
            ]);

        $html = $this->view->render('admin/attachments/settings', [
            'pageTitle' => $this->translator->trans('plugins.attachment.admin_title'),
            'activeRoute' => 'attachments',
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $this->settings->setSetting('attachment_max_size_mb', max(1, (int)($body['attachment_max_size_mb'] ?? 10)));
        $this->settings->setSetting('attachment_allowed_exts', trim((string)($body['attachment_allowed_exts'] ?? 'png,jpg,jpeg,webp,gif,pdf,zip,txt')));
        $this->settings->setSetting('attachment_max_per_post', max(1, (int)($body['attachment_max_per_post'] ?? 5)));

        return new Psr7Response(302, ['Location' => route('admin.attachments.settings')]);
    }
}
