<?php

declare(strict_types=1);

namespace App\Plugins\SiteSeoPlugin\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Plugins\SiteSeoPlugin\Services\SiteSeoService;
use App\View\TemplateEngine;

class AdminSiteSeoController
{
    private TemplateEngine $view;
    private Translator $translator;
    private SiteSeoService $service;

    public function __construct(
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?SiteSeoService $service = null
    ) {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
        $this->service = $service ?? new SiteSeoService();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $settings = $this->service->getSettings('global') ?? [
            'meta_title' => '',
            'meta_description' => '',
            'meta_keywords' => '',
            'og_title' => '',
            'og_description' => '',
            'og_image' => '',
            'og_type' => 'website',
            'twitter_card' => 'summary_large_image',
            'canonical_url' => '',
            'robots' => 'index, follow',
            'structured_data' => '',
        ];

        $html = $this->view->render('admin/plugins/site_seo', [
            'pageTitle' => $this->translator->trans('plugins.site_seo.admin_title'),
            'activeRoute' => 'plugins',
            'settings' => $settings,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $this->service->saveSettings('global', $body);

        $_SESSION['flash_success'] = $this->translator->trans('plugins.site_seo.updated_success');
        return new Psr7Response(302, ['Location' => route('admin.plugins.site_seo')]);
    }
}
