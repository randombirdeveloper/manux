<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class AdminSocialController
{
    private TemplateEngine $view;
    private Translator $translator;
    private SettingsSchemaManager $settingsManager;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?SettingsSchemaManager $settingsManager = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
        $this->settingsManager = $settingsManager ?? new SettingsSchemaManager();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $githubUrl = (string)$this->settingsManager->getSetting('social_github', 'https://github.com/enterprise-forum');
        $twitterUrl = (string)$this->settingsManager->getSetting('social_twitter', 'https://x.com/forum_official');
        $linkedinUrl = (string)$this->settingsManager->getSetting('social_linkedin', 'https://linkedin.com/company/forum-tech');

        $socialLinks = [
            ['platform' => 'GitHub', 'url' => $githubUrl, 'icon' => 'github'],
            ['platform' => 'X (Twitter)', 'url' => $twitterUrl, 'icon' => 'twitter'],
            ['platform' => 'LinkedIn', 'url' => $linkedinUrl, 'icon' => 'linkedin'],
        ];

        $html = $this->view->render('admin/social/index', [
            'pageTitle' => $this->translator->trans('admin.modules.social.title'),
            'activeRoute' => 'social',
            'socialLinks' => $socialLinks,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
