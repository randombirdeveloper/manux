<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class AdminSocialController
{
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $socialLinks = [
            ['platform' => 'GitHub', 'url' => 'https://github.com/enterprise-forum', 'icon' => 'github'],
            ['platform' => 'X (Twitter)', 'url' => 'https://x.com/forum_official', 'icon' => 'twitter'],
            ['platform' => 'LinkedIn', 'url' => 'https://linkedin.com/company/forum-tech', 'icon' => 'linkedin'],
        ];

        $html = $this->view->render('admin/social', [
            'pageTitle' => $this->translator->trans('admin.modules.social.title'),
            'activeRoute' => 'social',
            'socialLinks' => $socialLinks,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
