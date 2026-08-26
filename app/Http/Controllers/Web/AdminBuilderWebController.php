<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Report;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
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
    private EntityManager $em;

    public function __construct(
        ?TemplateEngine $templateEngine = null,
        ?ThemeManager $themeManager = null,
        ?ThemeCustomizer $themeCustomizer = null,
        ?EntityManager $em = null
    ) {
        $this->templateEngine = $templateEngine ?? new TemplateEngine();
        $this->themeManager = $themeManager ?? new ThemeManager();
        $this->themeCustomizer = $themeCustomizer ?? new ThemeCustomizer();
        $this->em = $em ?? new EntityManager();
    }

    public function dashboard(Psr7Request $request): Psr7Response
    {
        $users = $this->em->findBy(User::class);
        $threads = $this->em->findBy(Thread::class);
        $posts = $this->em->findBy(Post::class);
        $reports = $this->em->findBy(Report::class);

        $userCount = count($users);
        $threadCount = count($threads);
        $postCount = count($posts);

        $pendingReports = array_filter($reports, fn($r) => ($r->status ?? 'pending') === 'pending');
        $reportsCount = count($pendingReports);

        $sevenDaysAgo = date('Y-m-d H:i:s', strtotime('-7 days'));

        $usersThisWeek = count(array_filter($users, fn($u) => isset($u->created_at) && $u->created_at >= $sevenDaysAgo));
        $threadsThisWeek = count(array_filter($threads, fn($t) => isset($t->created_at) && $t->created_at >= $sevenDaysAgo));
        $postsThisWeek = count(array_filter($posts, fn($p) => isset($p->created_at) && $p->created_at >= $sevenDaysAgo));

        $calcGrowthPct = function (int $total, int $weekly): string {
            if ($total <= 0 || $weekly <= 0) {
                return "+0%";
            }
            if ($total === $weekly) {
                return "+100%";
            }
            $prev = max(1, $total - $weekly);
            $pct = (int) round(($weekly / $prev) * 100);
            return ($pct >= 0 ? "+" : "") . $pct . "%";
        };

        // Sort descending by ID for recent items
        usort($users, fn($a, $b) => ($b->id ?? 0) <=> ($a->id ?? 0));
        usort($threads, fn($a, $b) => ($b->id ?? 0) <=> ($a->id ?? 0));

        $stats = [
            'users_count' => $userCount,
            'users_weekly_count' => $usersThisWeek,
            'users_growth_pct' => $calcGrowthPct($userCount, $usersThisWeek),
            'threads_count' => $threadCount,
            'threads_weekly_count' => $threadsThisWeek,
            'threads_growth_pct' => $calcGrowthPct($threadCount, $threadsThisWeek),
            'posts_count' => $postCount,
            'posts_weekly_count' => $postsThisWeek,
            'posts_growth_pct' => $calcGrowthPct($postCount, $postsThisWeek),
            'reports_count' => $reportsCount,
            'recent_users' => array_slice($users, 0, 5),
            'recent_threads' => array_slice($threads, 0, 5),
        ];

        $html = $this->templateEngine->render('admin/dashboard/index', ['stats' => $stats, 'activeRoute' => 'dashboard'], 'admin');
        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function builder(Psr7Request $request): Psr7Response
    {
        $slug = $request->getAttribute('slug') ?? 'home';

        $componentsUrl = htmlspecialchars(function_exists('url') ? url('/api/v1/builder/components') : '/api/v1/builder/components');
        $layoutsUrl = htmlspecialchars(function_exists('url') ? url('/api/v1/builder/layouts') : '/api/v1/builder/layouts');
        $previewUrl = htmlspecialchars(function_exists('url') ? url('/api/v1/builder/preview') : '/api/v1/builder/preview');
        $saveLayoutUrl = htmlspecialchars(function_exists('url') ? url('/api/v1/builder/layouts') : '/api/v1/builder/layouts');

        $saveSuccessTitle = htmlspecialchars(__('admin.common.success') ?? 'Başarılı');
        $saveSuccessText = htmlspecialchars(__('admin.modules.settings.saved_success') ?? 'Layout saved successfully!');
        $errorTitle = htmlspecialchars(__('messages.error') ?? 'Hata');

        $builderHtml = "<div class='container--fluid p-4'>
            <div class='flex justify--between items--center mb-4 card p-4 card--glass'>
                <h1 class='text-2xl m-0'>" . __('builder.title') . " ({$slug})</h1>
                <div class='flex gap--sm'>
                    <a href='" . site_url('/') . "' class='btn btn--ghost btn--sm' target='_blank'>" . __('builder.preview') . "</a>
                </div>
            </div>
            <div id='page-builder-root' data-slug='{$slug}' data-components-url='{$componentsUrl}' data-layouts-url='{$layoutsUrl}' data-preview-url='{$previewUrl}' data-save-layout-url='{$saveLayoutUrl}' data-save-success-title='{$saveSuccessTitle}' data-save-success-text='{$saveSuccessText}' data-error-title='{$errorTitle}'></div>
        </div>
        <script type='module' src='" . asset('js/core/app.js') . "'></script>";

        $html = $this->templateEngine->render('threads/index', ['content' => $builderHtml, 'threads' => [], 'activeRoute' => 'builder'], 'admin');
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
