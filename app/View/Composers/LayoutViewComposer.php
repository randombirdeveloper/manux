<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Application\Services\CachedForumStatsService;
use App\Auth\ImpersonationManager;
use App\Core\Config;
use App\Core\Container;
use App\Core\Path;
use App\Http\Middlewares\CsrfMiddleware;
use App\Services\ThemeResolutionService;
use App\Settings\SettingsSchemaManager;
use App\View\Presenters\ErrorPagePresenter;
use App\View\TemplateEngine;
use App\View\Theme\StyleLoader;
use App\View\ThemeManager;
use App\View\ViewModels\ShellViewModel;

final class LayoutViewComposer
{
    public static function compose(string $key, array $data): array
    {
        return match ($key) {
            'layouts/main' => self::composeMainLayout($data),
            'layouts/admin' => self::composeAdminLayout($data),
            'layouts/auth' => self::composeAuthLayout($data),
            'layouts/moderation' => self::composeModerationLayout($data),
            'layouts/profile' => self::composeProfileLayout($data),
            'errors/403' => self::composeErrorLayout($data, 403),
            'errors/404' => self::composeErrorLayout($data, 404),
            'errors/500' => self::composeErrorLayout($data, 500),
            'maintenance/index' => self::composeMaintenance($data),
            default => $data,
        };
    }

    private static function composeErrorLayout(array $data, int $statusCode): array
    {
        StyleLoader::getInstance()->clear()->load([
            'outfit',
            'fontawesome',
            'error_page_css',
            'admin_theme_bootstrap_js',
            'error_page_js',
        ]);
        return array_merge($data, ErrorPagePresenter::buildContext(array_merge($data, ['statusCode' => $statusCode])));
    }

    private static function composeMainLayout(array $data): array
    {
        $shellModel = ($data['shellViewModel'] ?? ($data['shellModel'] ?? null)) instanceof ShellViewModel
            ? ($data['shellViewModel'] ?? $data['shellModel'])
            : new ShellViewModel(
                currentRoute: (string)($data['current_route_name'] ?? ($data['routeName'] ?? '')),
                navigation: is_array($data['navigation'] ?? null) ? $data['navigation'] : null,
                hasStatsRendered: !empty($data['has_stats_rendered']),
                hideGlobalStats: (bool)($data['hideGlobalStats'] ?? false)
            );
        $data['shellModel'] = $shellModel;
        $data['shellViewModel'] = $shellModel;
        $data['activeRoute'] = (string)($data['activeRoute'] ?? TemplateEngine::getShared('activeRoute', ''));
        $impersonation = new ImpersonationManager();
        $data['isImpersonating'] = $impersonation->isImpersonating();
        $data['impersonatedName'] = (string)($_SESSION['username'] ?? '');
        return $data;
    }

    private static function composeAdminLayout(array $data): array
    {
        StyleLoader::getInstance()->enqueue('sweetalert2_css')->enqueue('sweetalert2_js');
        $themeManager = ($data['themeManager'] ?? null) instanceof ThemeManager ? $data['themeManager'] : new ThemeManager();
        $data['themeManager'] = $themeManager;
        $container = Container::getInstance();
        $themeResolver = $container->has(ThemeResolutionService::class)
            ? $container->get(ThemeResolutionService::class)
            : new ThemeResolutionService();
        $userId = (int)($_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? ($_SESSION['auth_user_id'] ?? 0)));
        $tenantId = (string)($_SESSION['tenant_id'] ?? 'default');
        $themeDefaults = $themeResolver->resolveThemeDefaults($tenantId, $userId > 0 ? $userId : null);
        $defaultMode = (string)($themeDefaults['mode'] ?? 'dark');
        $defaultAccent = (string)($themeDefaults['accent'] ?? 'crimson');
        $defaultFont = (string)($themeDefaults['font_preset'] ?? 'modern');
        $schema = $container->has(SettingsSchemaManager::class)
            ? $container->get(SettingsSchemaManager::class)
            : new SettingsSchemaManager();
        $spaRaw = $schema->get('performance_spa_admin', true);
        $data['defaultMode'] = $defaultMode;
        $data['defaultAccent'] = $defaultAccent;
        $data['defaultFont'] = $defaultFont;
        $data['spaAdminEnabled'] = $spaRaw === true || $spaRaw === 1 || $spaRaw === '1' || $spaRaw === 'true';
        $safeAccent = preg_replace('/[^a-z0-9_-]/i', '', $defaultAccent) ?: 'crimson';
        $data['safeAccentClass'] = 'accent-' . $safeAccent;
        $data['activeRouteName'] = (string)($data['activeRoute'] ?? TemplateEngine::getShared('activeRoute', ''));
        $data['headPartial'] = Path::themes('default/admin/partials/head.twig');
        $data['mybbHeaderPartial'] = Path::themes('default/admin/partials/mybb-header.twig');
        $data['sidebarPartial'] = Path::themes('default/admin/partials/sidebar.twig');
        $flashObj = $data['flash'] ?? null;
        $flashSuccess = is_object($flashObj) && method_exists($flashObj, 'get') ? $flashObj->get('success') : null;
        $flashError = is_object($flashObj) && method_exists($flashObj, 'get') ? $flashObj->get('error') : null;
        $data['swalSuccess'] = $_SESSION['swal_success'] ?? $_SESSION['flash_success'] ?? $flashSuccess ?? null;
        $data['swalError'] = $_SESSION['swal_error'] ?? $_SESSION['flash_error'] ?? $flashError ?? null;
        unset($_SESSION['swal_success'], $_SESSION['swal_error'], $_SESSION['flash_success'], $_SESSION['flash_error']);
        if (!isset($data['sidebarHtml'])) {
            $data['activeRoute'] = $data['activeRouteName'];
            $data = AdminPageViewComposer::compose('admin/partials/sidebar', $data);
            $data = AdminPageViewComposer::compose('admin/partials/mybb-header', $data);
        }
        return $data;
    }

    private static function composeAuthLayout(array $data): array
    {
        StyleLoader::getInstance()->enqueue('sweetalert2_css')->enqueue('sweetalert2_js');
        $currentLocale = function_exists('current_locale') ? current_locale() : 'tr';
        $siteTitle = (string)Config::get('app.name', 'Manux');
        $pageTitle = isset($data['title']) && $data['title'] !== '' ? $data['title'] . ' — ' . $siteTitle : $siteTitle;
        $container = Container::getInstance();
        $themeService = $container->has(ThemeResolutionService::class)
            ? $container->get(ThemeResolutionService::class)
            : new ThemeResolutionService();
        $resolvedTheme = $themeService->resolveThemeDefaults((string)($_SESSION['tenant_id'] ?? 'default'), (int)($_SESSION['user_id'] ?? 0));
        $themeMode = (string)($resolvedTheme['mode'] ?? 'dark');
        $themeAccent = (string)($resolvedTheme['accent'] ?? 'crimson');
        $data['currentLocale'] = $currentLocale;
        $data['siteTitle'] = $siteTitle;
        $data['pageTitle'] = $pageTitle;
        $data['themeMode'] = $themeMode;
        $data['themeAccent'] = $themeAccent;
        $data['accentClass'] = $themeAccent !== 'crimson' ? 'accent-' . $themeAccent : '';
        $data['csrfToken'] = CsrfMiddleware::getToken();
        $data['languagesList'] = function_exists('supported_languages') ? supported_languages($currentLocale) : [];
        $data['swalSuccess'] = $_SESSION['swal_success'] ?? $_SESSION['flash_success'] ?? null;
        $data['swalError'] = $_SESSION['swal_error'] ?? $_SESSION['flash_error'] ?? null;
        unset($_SESSION['swal_success'], $_SESSION['swal_error'], $_SESSION['flash_success'], $_SESSION['flash_error']);
        return $data;
    }

    private static function composeModerationLayout(array $data): array
    {
        StyleLoader::getInstance()
            ->enqueue('admin_style')->enqueue('moderation_css')->enqueue('sweetalert2_css')
            ->enqueue('sweetalert2_js')->enqueue('csrf_manager_js')->enqueue('ui_helpers_js')->enqueue('moderation_actions_js');
        $data['siteName'] = (string)Config::get('app.name', 'Manux');
        $data['siteDesc'] = (string)Config::get('app.description', '');
        $data['activeRoute'] = (string)($data['activeRoute'] ?? ($_SERVER['REQUEST_URI'] ?? ''));
        $data['csrfToken'] = CsrfMiddleware::getToken();
        $data['swalSuccess'] = $_SESSION['swal_success'] ?? null;
        $data['swalError'] = $_SESSION['swal_error'] ?? null;
        unset($_SESSION['swal_success'], $_SESSION['swal_error']);
        return $data;
    }

    private static function composeProfileLayout(array $data): array
    {
        StyleLoader::getInstance()->enqueueProfile()->enqueue('user_settings_js');
        $data['currentUserId'] = (int)(function_exists('current_user_id') ? (current_user_id() ?? ($_SESSION['user_id'] ?? 0)) : ($_SESSION['user_id'] ?? 0));
        $data['currentUsername'] = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? ''));
        $data['activeTab'] = (string)($data['activeTab'] ?? ($data['activeProfileNav'] ?? ''));
        $data['pageTitle'] = (string)($data['title'] ?? ($data['pageTitle'] ?? __('theme.profile_nav.title')));
        if (!isset($data['breadcrumbs']) || !is_array($data['breadcrumbs'])) {
            $data['breadcrumbs'] = [
                ['label' => (string)__('theme.breadcrumbs.home'), 'url' => route('forum.index'), 'active' => false],
                ['label' => (string)__('theme.profile_nav.title'), 'url' => route('user.settings.general'), 'active' => false],
                ['label' => $data['pageTitle'], 'url' => '', 'active' => true],
            ];
        }
        return $data;
    }

    private static function composeMaintenance(array $data): array
    {
        $config = is_array($data['config'] ?? null) ? $data['config'] : [];
        $totalThreads = $totalPosts = $totalUsers = 0;
        $container = Container::getInstance();
        if ($container->has(CachedForumStatsService::class)) {
            try {
                $stats = $container->get(CachedForumStatsService::class)->getForumStats();
                $totalThreads = (int)($stats['total_threads'] ?? 0);
                $totalPosts = (int)($stats['total_posts'] ?? 0);
                $totalUsers = (int)($stats['total_users'] ?? 0);
            } catch (\Throwable $e) {
                $totalThreads = 0;
            }
        }
        $posters = (array)($config['posters'] ?? []);
        if ($posters === []) {
            $pDir = Path::public('assets/maintenance/posters');
            $pFiles = is_dir($pDir) ? glob($pDir . '/*.webp') : false;
            if (is_array($pFiles) && $pFiles !== []) {
                $posters = array_map(static fn (string $f): string => '/assets/maintenance/posters/' . basename($f), $pFiles);
                sort($posters, SORT_NATURAL);
            }
        }
        $pCount = count($posters);
        if ($pCount <= 1) {
            $t1 = $t2 = $t3 = $t4 = $posters;
        } else {
            $chunks = array_chunk($posters, max(1, (int)ceil($pCount / 4)));
            $t1 = $chunks[0] ?? $posters;
            $t2 = $chunks[1] ?? $chunks[0] ?? $posters;
            $t3 = $chunks[2] ?? $chunks[0] ?? $posters;
            $t4 = $chunks[3] ?? $chunks[1] ?? $chunks[0] ?? $posters;
        }
        $buildTrack = static function (array $items): array {
            if ($items === []) {
                return [];
            }
            $group = $items;
            while (count($group) < 8) {
                $group = array_merge($group, $items);
            }
            return array_merge($group, $group, $group);
        };
        $data['totalThreads'] = $totalThreads;
        $data['totalPosts'] = $totalPosts;
        $data['totalUsers'] = $totalUsers;
        $data['posters'] = $posters;
        $data['tracks'] = [
            ['class' => 'scroll-left-1', 'items' => $buildTrack($t1)],
            ['class' => 'scroll-right-1', 'items' => $buildTrack($t2)],
            ['class' => 'scroll-left-2', 'items' => $buildTrack($t3)],
            ['class' => 'scroll-right-2', 'items' => $buildTrack($t4)],
        ];
        return $data;
    }
}
