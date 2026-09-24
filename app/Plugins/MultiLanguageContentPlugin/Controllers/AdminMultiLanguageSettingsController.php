<?php

declare(strict_types=1);

namespace App\Plugins\MultiLanguageContentPlugin\Controllers;

use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class AdminMultiLanguageSettingsController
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
        $enableCategories = (bool)$this->settings->getSetting('multi_lang_enable_categories', true);
        $enableBlog = (bool)$this->settings->getSetting('multi_lang_enable_blog', true);

        $form = FormBuilder::create(route('admin.plugins.multi_lang.update'), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->checkbox('multi_lang_enable_categories', [
                'label' => $this->translator->trans('plugins.multi_lang_content.enable_categories'),
                'checked' => $enableCategories,
                'help' => $this->translator->trans('plugins.multi_lang_content.tab_hint'),
            ])
            ->checkbox('multi_lang_enable_blog', [
                'label' => $this->translator->trans('plugins.multi_lang_content.enable_blog'),
                'checked' => $enableBlog,
                'help' => $this->translator->trans('plugins.multi_lang_content.tab_hint'),
            ]);

        $html = $this->view->render('admin/settings/generic', [
            'pageTitle' => $this->translator->trans('plugins.multi_lang_content.settings_title'),
            'activeRoute' => 'plugins',
            'formHtml' => $form->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $this->settings->setSetting('multi_lang_enable_categories', !empty($body['multi_lang_enable_categories']));
        $this->settings->setSetting('multi_lang_enable_blog', !empty($body['multi_lang_enable_blog']));

        return new Psr7Response(302, ['Location' => route('admin.plugins.multi_lang.settings')]);
    }
}
