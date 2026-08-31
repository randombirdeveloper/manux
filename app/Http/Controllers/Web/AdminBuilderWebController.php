<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Contracts\EntityStoreInterface;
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
    private EntityStoreInterface $em;

    public function __construct(
        ?TemplateEngine $templateEngine = null,
        ?ThemeManager $themeManager = null,
        ?ThemeCustomizer $themeCustomizer = null,
        ?EntityStoreInterface $em = null
    ) {
        $this->templateEngine = $templateEngine ?? app(TemplateEngine::class);
        $this->themeManager = $themeManager ?? app(ThemeManager::class);
        $this->themeCustomizer = $themeCustomizer ?? app(ThemeCustomizer::class);
        $this->em = $em ?? app(EntityStoreInterface::class);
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

        $sevenDaysAgoTs = strtotime('-7 days');
        $parseTimestamp = function (mixed $val): int {
            if (empty($val)) return 0;
            if (is_numeric($val)) return (int)$val;
            $ts = strtotime((string)$val);
            return $ts !== false ? $ts : 0;
        };

        $usersThisWeek = count(array_filter($users, fn($u) => !empty($u->created_at) && $parseTimestamp($u->created_at) >= $sevenDaysAgoTs));
        $threadsThisWeek = count(array_filter($threads, fn($t) => !empty($t->created_at) && $parseTimestamp($t->created_at) >= $sevenDaysAgoTs));
        $postsThisWeek = count(array_filter($posts, fn($p) => !empty($p->created_at) && $parseTimestamp($p->created_at) >= $sevenDaysAgoTs));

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

        
        usort($users, fn($a, $b) => ($b->id ?? 0) <=> ($a->id ?? 0));
        usort($threads, fn($a, $b) => ($b->id ?? 0) <=> ($a->id ?? 0));

        $stats = [
            'users_count' => $userCount,
            'total_users' => $userCount,
            'users_weekly_count' => $usersThisWeek,
            'users_this_week' => $usersThisWeek,
            'users_growth_pct' => $calcGrowthPct($userCount, $usersThisWeek),
            'threads_count' => $threadCount,
            'total_threads' => $threadCount,
            'threads_weekly_count' => $threadsThisWeek,
            'threads_this_week' => $threadsThisWeek,
            'threads_growth_pct' => $calcGrowthPct($threadCount, $threadsThisWeek),
            'posts_count' => $postCount,
            'total_posts' => $postCount,
            'posts_weekly_count' => $postsThisWeek,
            'posts_this_week' => $postsThisWeek,
            'posts_growth_pct' => $calcGrowthPct($postCount, $postsThisWeek),
            'reports_count' => $reportsCount,
            'pending_reports' => $reportsCount,
            'recent_users' => array_slice($users, 0, 5),
            'recent_threads' => array_slice($threads, 0, 5),
        ];

        $html = $this->templateEngine->render('admin/dashboard/index', ['stats' => $stats, 'activeRoute' => 'dashboard'], 'admin');
        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function builder(Psr7Request $request): Psr7Response
    {
        $slug = (string)($request->getAttribute('slug') ?? 'home');
        $html = $this->templateEngine->render('admin/builder/index', [
            'pageTitle' => __('builder.title'),
            'activeRoute' => 'builder',
            'slug' => $slug,
            'componentsUrl' => url('/api/v1/builder/components'),
            'layoutsUrl' => url('/api/v1/builder/layouts'),
            'previewUrl' => url('/api/v1/builder/preview'),
            'saveLayoutUrl' => url('/api/v1/builder/layouts'),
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
