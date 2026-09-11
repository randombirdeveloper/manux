<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Admin\Dashboard\DashboardQueryService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\View\TemplateEngine;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;

class AdminBuilderWebController
{
    private TemplateEngine $templateEngine;
    private ThemeManager $themeManager;
    private ThemeCustomizer $themeCustomizer;
    private DashboardQueryService $dashboardService;
    private UserRepositoryInterface $users;
    private ThreadRepositoryInterface $threads;

    public function __construct(
        ?TemplateEngine $templateEngine = null,
        ?ThemeManager $themeManager = null,
        ?ThemeCustomizer $themeCustomizer = null,
        ?DashboardQueryService $dashboardService = null,
        ?UserRepositoryInterface $users = null,
        ?ThreadRepositoryInterface $threads = null
    ) {
        $this->templateEngine = $templateEngine ?? app(TemplateEngine::class);
        $this->themeManager = $themeManager ?? app(ThemeManager::class);
        $this->themeCustomizer = $themeCustomizer ?? app(ThemeCustomizer::class);
        $this->dashboardService = $dashboardService ?? app(DashboardQueryService::class);
        $this->users = $users ?? app(UserRepositoryInterface::class);
        $this->threads = $threads ?? app(ThreadRepositoryInterface::class);
    }

    public function dashboard(Psr7Request $request): Psr7Response
    {
        $metrics = $this->dashboardService->getMetrics();
        $health = $this->dashboardService->getHealthStatus();
        $recentUsers = $this->users->findBy([], ['id' => 'DESC'], 5);
        $recentThreads = $this->threads->findBy([], ['id' => 'DESC'], 5);

        $stats = array_merge($metrics, [
            'users_weekly_count' => $metrics['users_this_week'],
            'threads_weekly_count' => $metrics['threads_this_week'],
            'posts_weekly_count' => $metrics['posts_this_week'],
            'recent_users' => $recentUsers,
            'recent_threads' => $recentThreads,
            'health' => $health,
        ]);

        $html = $this->templateEngine->render('admin/dashboard/index', ['stats' => $stats, 'health' => $health, 'activeRoute' => 'dashboard'], 'admin');
        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function builder(Psr7Request $request): Psr7Response
    {
        $slug = (string)($request->getAttribute('slug') ?? 'home');
        $html = $this->templateEngine->render('admin/builder/index', [
            'pageTitle' => __('builder.title'),
            'activeRoute' => 'builder',
            'slug' => $slug,
            'componentsUrl' => function_exists('route') ? route('api.v1.get.builder.components') : url('/api/v1/builder/components'),
            'layoutsUrl' => function_exists('route') ? route('api.v1.get.builder.layouts') : url('/api/v1/builder/layouts'),
            'previewUrl' => function_exists('route') ? route('api.v1.post.builder.preview') : url('/api/v1/builder/preview'),
            'saveLayoutUrl' => function_exists('route') ? route('api.v1.post.builder.layouts') : url('/api/v1/builder/layouts'),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function customizer(Psr7Request $request): Psr7Response
    {
        $themes = $this->themeManager->getAvailableThemes();
        $activeTheme = $this->themeManager->getActiveTheme();
        $customizations = $this->themeCustomizer->getCustomizations($activeTheme);

        $title = __('builder.customizer');
        $themeSettingsLabel = __('admin.modules.themes.customize') . " ({$activeTheme})";
        $primaryLabel = __('admin.theme_widget.accent_palette');
        $secondaryLabel = __('admin.modules.themes.name');
        $installedThemesLabel = __('admin.nav.themes');
        $activeText = __('admin.common.active');
        $formAction = htmlspecialchars(function_exists('route') ? route('admin.themes.customize') : admin_url('themes/customize'));

        $customizerHtml = "<div class='container--fluid p-4'>
            <div class='card p-6 mb-6 card--glass'>
                <h1 class='text-2xl mb-4'>{$title}</h1>
                <div class='grid grid--cols-2 gap--lg'>
                    <div class='card p-4'>
                        <h3 class='text-lg mb-3'>{$themeSettingsLabel}</h3>
                        <form action='{$formAction}' method='POST' class='flex flex--col gap--md'>
                            <div class='form-group'>
                                <label class='form-label'>{$primaryLabel}</label>
                                <input type='color' name='primary' value='" . htmlspecialchars($customizations['colors']['primary'] ?? '#0284c7') . "' class='input' />
                            </div>
                            <div class='form-group'>
                                <label class='form-label'>{$secondaryLabel}</label>
                                <input type='color' name='secondary' value='" . htmlspecialchars($customizations['colors']['secondary'] ?? '#6366f1') . "' class='input' />
                            </div>
                            <button type='submit' class='btn btn--primary'>" . __('builder.save_layout') . "</button>
                        </form>
                    </div>
                    <div class='card p-4'>
                        <h3 class='text-lg mb-3'>{$installedThemesLabel}</h3>
                        <div class='flex flex--col gap--sm'>";

        foreach ($themes as $t) {
            $name = htmlspecialchars($t['name']);
            $version = htmlspecialchars($t['version']);
            $activeBadge = $t['is_active'] ? "<span class='badge badge--success'>{$activeText}</span>" : "";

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
