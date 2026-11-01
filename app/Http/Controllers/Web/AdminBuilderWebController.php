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
            'componentsUrl' => route('api.v1.get.builder.components'),
            'layoutsUrl' => route('api.v1.get.builder.layouts'),
            'previewUrl' => route('api.v1.post.builder.preview'),
            'saveLayoutUrl' => route('api.v1.post.builder.layouts'),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function customizer(Psr7Request $request): Psr7Response
    {
        $themes = $this->themeManager->getAvailableThemes();
        $activeTheme = $this->themeManager->getActiveTheme();
        $customizations = $this->themeCustomizer->getCustomizations($activeTheme);

        $formAction = function_exists('route') ? route('admin.themes.customize') : admin_url('themes/customize');

        $html = $this->templateEngine->render('admin/themes/customize', [
            'pageTitle' => __('builder.customizer'),
            'activeRoute' => 'themes_customize',
            'themes' => $themes,
            'activeTheme' => $activeTheme,
            'customizations' => $customizations,
            'formAction' => $formAction,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }
}
