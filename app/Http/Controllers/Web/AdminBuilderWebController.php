<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\View\TemplateEngine;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;

class AdminBuilderWebController
{
    private TemplateEngine $templateEngine;
    private ThemeManager $themeManager;
    private ThemeCustomizer $themeCustomizer;

    public function __construct(
        ?TemplateEngine $templateEngine = null,
        ?ThemeManager $themeManager = null,
        ?ThemeCustomizer $themeCustomizer = null
    ) {
        $this->templateEngine = $templateEngine ?? new TemplateEngine();
        $this->themeManager = $themeManager ?? new ThemeManager();
        $this->themeCustomizer = $themeCustomizer ?? new ThemeCustomizer();
    }

    public function dashboard(Psr7Request $request): Psr7Response
    {
        $stats = [
            'users_count' => 120,
            'threads_count' => 450,
            'posts_count' => 1890,
            'reports_count' => 3,
        ];

        $html = $this->templateEngine->render('admin/dashboard', ['stats' => $stats, 'activeRoute' => 'dashboard'], 'admin');
        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function builder(Psr7Request $request): Psr7Response
    {
        $slug = $request->getAttribute('slug') ?? 'home';

        $builderHtml = "<div class='container--fluid p-4'>
            <div class='flex justify--between items--center mb-4 card p-4 card--glass'>
                <h1 class='text-2xl m-0'>" . __('builder.title') . " ({$slug})</h1>
                <div class='flex gap--sm'>
                    <a href='/' class='btn btn--ghost btn--sm' target='_blank'>" . __('builder.preview') . "</a>
                </div>
            </div>
            <div id='page-builder-root'></div>
        </div>
        <script type='module' src='/themes/default/assets/js/core/app.js'></script>";

        $html = $this->templateEngine->render('threads/index', ['content' => $builderHtml, 'threads' => [], 'activeRoute' => 'builder'], 'admin');
        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function customizer(Psr7Request $request): Psr7Response
    {
        $themes = $this->themeManager->getAvailableThemes();
        $activeTheme = $this->themeManager->getActiveTheme();
        $customizations = $this->themeCustomizer->getCustomizations($activeTheme);

        $title = __('builder.customizer');

        $customizerHtml = "<div class='container--fluid p-4'>
            <div class='card p-6 mb-6 card--glass'>
                <h1 class='text-2xl mb-4'>{$title}</h1>
                <div class='grid grid--cols-2 gap--lg'>
                    <div class='card p-4'>
                        <h3 class='text-lg mb-3'>Theme Settings ({$activeTheme})</h3>
                        <form action='/admin/themes/customize' method='POST' class='flex flex--col gap--md'>
                            <div class='form-group'>
                                <label class='form-label'>Primary Color</label>
                                <input type='color' name='primary' value='" . htmlspecialchars($customizations['colors']['primary'] ?? '#0284c7') . "' class='input' />
                            </div>
                            <div class='form-group'>
                                <label class='form-label'>Secondary Color</label>
                                <input type='color' name='secondary' value='" . htmlspecialchars($customizations['colors']['secondary'] ?? '#6366f1') . "' class='input' />
                            </div>
                            <button type='submit' class='btn btn--primary'>" . __('builder.save_layout') . "</button>
                        </form>
                    </div>
                    <div class='card p-4'>
                        <h3 class='text-lg mb-3'>Installed Themes</h3>
                        <div class='flex flex--col gap--sm'>";

        foreach ($themes as $t) {
            $name = htmlspecialchars($t['name']);
            $version = htmlspecialchars($t['version']);
            $activeBadge = $t['is_active'] ? "<span class='badge badge--success'>Active</span>" : "";

            $customizerHtml .= "<div class='card card--hoverable p-3 flex justify--between items--center'>
                <div>
                    <strong>{$name}</strong> <small class='text-muted'>v{$version}</small>
                </div>
                {$activeBadge}
            </div>";
        }

        $customizerHtml .= "</div></div></div></div></div>";

        $html = $this->templateEngine->render('threads/index', ['content' => $customizerHtml, 'threads' => [], 'activeRoute' => 'themes_customize'], 'admin');
        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }
}

