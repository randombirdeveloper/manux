<?php

declare(strict_types=1);

namespace App\View\Presenters;

use App\Application\Contracts\MaintenanceManagerInterface;
use App\Core\Config;
use App\Core\Path;
use App\Core\Routing\RouteCatalog;
use App\Http\Middlewares\CsrfMiddleware;
use App\Services\ThemeResolutionService;
use App\Settings\SettingsSchemaManager;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final class ErrorPagePresenter
{
    public static function buildContext(array $inputData = [], ?ServerRequestInterface $request = null): array
    {
        $context = $inputData;

        $statusCode = (int)($context['statusCode'] ?? 500);
        $currentLocale = (string)($context['locale'] ?? ($_GET['lang'] ?? ($_SESSION['locale'] ?? ($_COOKIE['locale'] ?? Config::get('app.locale', 'tr')))));
        $supported = function_exists('supported_locales') ? supported_locales() : ['tr', 'en', 'de'];
        if (!in_array($currentLocale, $supported, true)) {
            $currentLocale = (string)Config::get('app.locale', 'tr');
        }
        $context['currentLocale'] = $currentLocale;
        $context['locale'] = $currentLocale;

        $requestUri = (string)($context['requestUri'] ?? ($request?->getUri()->getPath() ?? ($_SERVER['REQUEST_URI'] ?? '/')));
        $context['requestUri'] = $requestUri;

        $path = (string)(parse_url($requestUri, PHP_URL_PATH) ?: '/');
        $query = [];
        parse_str((string)(parse_url($requestUri, PHP_URL_QUERY) ?: ''), $query);
        $localeUrls = [];
        foreach ($supported as $loc) {
            $query['lang'] = $loc;
            $localeUrls[$loc] = $path . '?' . http_build_query($query);
        }
        $context['localeUrls'] = $localeUrls;

        $settingsManager = $context['settings'] ?? null;
        if ($settingsManager === null) {
            try {
                if (function_exists('app') && app()->has(SettingsSchemaManager::class)) {
                    $settingsManager = app(SettingsSchemaManager::class);
                } else {
                    $settingsManager = new SettingsSchemaManager();
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $settingsManager = null;
            }
        }

        $defaultSiteName = function_exists('config') ? (string)config('app.name', 'Manux') : 'Manux';
        $siteName = (string)($context['siteName'] ?? ($settingsManager?->getSetting('site_name', $defaultSiteName) ?? $defaultSiteName));
        $context['siteName'] = $siteName;
        $context['siteTitle'] = strtoupper($siteName);

        $logoSrc = (string)($context['logoSrc'] ?? (function_exists('config') ? (string)config('app.logo', '') : ''));
        $context['logoSrc'] = $logoSrc;

        $homeUrl = (string)($context['homeUrl'] ?? (function_exists('route') ? route('forum.index') : '/'));
        $categoriesUrl = (string)($context['categoriesUrl'] ?? (function_exists('route') ? route('categories.index') : ''));
        $searchUrl = (string)($context['searchUrl'] ?? (function_exists('route') ? route('search.results') : ''));

        try {
            if (class_exists(RouteCatalog::class)) {
                $catalog = RouteCatalog::getDefaultInstance();
                if ($catalog->has('forum.index')) {
                    $homeUrl = route('forum.index');
                }
                if ($catalog->has('categories.index')) {
                    $categoriesUrl = route('categories.index');
                }
                if ($catalog->has('search.results')) {
                    $searchUrl = route('search.results');
                }
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        $context['homeUrl'] = $homeUrl;
        $context['categoriesUrl'] = $categoriesUrl;
        $context['searchUrl'] = $searchUrl;

        $maintenanceConfig = (array)($context['config'] ?? []);
        if (empty($maintenanceConfig)) {
            try {
                $mManager = $context['maintenanceManager'] ?? (function_exists('app') && app()->has(MaintenanceManagerInterface::class)
                    ? app(MaintenanceManagerInterface::class)
                    : null);
                if ($mManager !== null) {
                    $maintenanceConfig = (array)$mManager->getMaintenanceConfig();
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $maintenanceConfig = [];
            }
        }
        $context['config'] = $maintenanceConfig;

        $theme = (string)($context['theme'] ?? 'default');
        $mode = (string)($context['mode'] ?? 'dark');
        $accent = (string)($context['accent'] ?? 'crimson');

        try {
            $tResolution = $context['themeResolution'] ?? (function_exists('app') && app()->has(ThemeResolutionService::class)
                ? app(ThemeResolutionService::class)
                : new ThemeResolutionService());
            $userId = (int)($_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? 0);
            $tenantId = (string)($request?->getAttribute('tenant_id') ?? 'default');
            $theme = $tResolution->resolveTheme($tenantId, $userId > 0 ? $userId : null);
            $mode = $tResolution->resolveMode($tenantId, $userId > 0 ? $userId : null);
            $accent = $tResolution->resolveAccent($tenantId, $userId > 0 ? $userId : null);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $theme = 'default';
            $mode = 'dark';
            $accent = 'crimson';
        }

        if (isset($_COOKIE['theme_mode']) && in_array($_COOKIE['theme_mode'], ['dark', 'light', 'midnight', 'ocean'], true)) {
            $mode = (string)$_COOKIE['theme_mode'];
        }
        if (isset($_COOKIE['theme_accent']) && in_array($_COOKIE['theme_accent'], ['crimson', 'emerald', 'indigo', 'amber', 'cyan'], true)) {
            $accent = (string)$_COOKIE['theme_accent'];
        }

        if (!in_array($mode, ['dark', 'light', 'midnight', 'ocean'], true)) {
            $mode = 'dark';
        }
        $hexAccentMap = [
            '#eb1536' => 'crimson',
            '#e11d48' => 'crimson',
            '#10b981' => 'emerald',
            '#6366f1' => 'indigo',
            '#f59e0b' => 'amber',
            '#06b6d4' => 'cyan',
        ];
        $lowerAccent = strtolower(trim($accent));
        if (isset($hexAccentMap[$lowerAccent])) {
            $accent = $hexAccentMap[$lowerAccent];
        } elseif (!in_array($accent, ['crimson', 'emerald', 'indigo', 'amber', 'cyan'], true)) {
            $accent = 'crimson';
        }

        $context['theme'] = $theme;
        $context['mode'] = $mode;
        $context['accent'] = $accent;

        $overlayOpacity = (float)($context['overlayOpacity'] ?? ($maintenanceConfig['overlay_opacity'] ?? 0.82));
        $animSpeed = (string)($context['animSpeed'] ?? ($maintenanceConfig['animation_speed'] ?? 'normal'));
        $sakuraEnabled = !isset($context['sakuraEnabled'])
            ? (!isset($maintenanceConfig['sakura_enabled']) || !empty($maintenanceConfig['sakura_enabled']))
            : !empty($context['sakuraEnabled']);

        $context['overlayOpacity'] = $overlayOpacity;
        $context['animSpeed'] = $animSpeed;
        $context['sakuraEnabled'] = $sakuraEnabled;

        $posters = (array)($context['posters'] ?? ($maintenanceConfig['posters'] ?? []));
        if (empty($posters)) {
            try {
                $pDir = Path::public('assets/maintenance/posters');
                $pFiles = is_dir($pDir) ? glob($pDir . '/*.webp') : false;
                if ($pFiles !== false && !empty($pFiles)) {
                    $posters = array_map(static fn ($f) => '/assets/maintenance/posters/' . basename((string)$f), $pFiles);
                    sort($posters, SORT_NATURAL);
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $posters = [];
            }
        }
        $context['posters'] = $posters;

        $tracks = (array)($context['tracks'] ?? []);
        if (empty($tracks)) {
            $pCount = count($posters);
            if ($pCount === 0) {
                $t1 = $t2 = $t3 = $t4 = [];
            } elseif ($pCount === 1) {
                $t1 = $t2 = $t3 = $t4 = $posters;
            } else {
                $chunks = array_chunk($posters, max(1, (int)ceil($pCount / 4)));
                $t1 = $chunks[0] ?? $posters;
                $t2 = $chunks[1] ?? $chunks[0] ?? $posters;
                $t3 = $chunks[2] ?? $chunks[0] ?? $posters;
                $t4 = $chunks[3] ?? $chunks[1] ?? $chunks[0] ?? $posters;
            }
            $buildTrack = static function (array $items): array {
                if (empty($items)) {
                    return [];
                }
                $group = $items;
                while (count($group) < 8) {
                    $group = array_merge($group, $items);
                }
                return array_merge($group, $group, $group);
            };
            $tracks = [
                ['class' => 'scroll-left-1', 'items' => $buildTrack($t1)],
                ['class' => 'scroll-right-1', 'items' => $buildTrack($t2)],
                ['class' => 'scroll-left-2', 'items' => $buildTrack($t3)],
                ['class' => 'scroll-right-2', 'items' => $buildTrack($t4)],
            ];
        }
        $context['tracks'] = $tracks;

        $context['modeOptions'] = [
            'dark' => ['icon' => 'fa-moon', 'lbl' => __('maintenance.modes.dark')],
            'light' => ['icon' => 'fa-sun', 'lbl' => __('maintenance.modes.light')],
            'midnight' => ['icon' => 'fa-star', 'lbl' => __('maintenance.modes.midnight')],
            'ocean' => ['icon' => 'fa-water', 'lbl' => __('maintenance.modes.ocean')],
        ];
        $context['accentOptions'] = [
            'crimson' => __('maintenance.accents.crimson'),
            'emerald' => __('maintenance.accents.emerald'),
            'indigo' => __('maintenance.accents.indigo'),
            'amber' => __('maintenance.accents.amber'),
            'cyan' => __('maintenance.accents.cyan'),
        ];
        $context['bgModeOptions'] = [
            'auto' => __('maintenance.bg_modes.auto'),
            'scrolling' => __('maintenance.bg_modes.scrolling'),
            'static' => __('maintenance.bg_modes.static'),
            'solid' => __('maintenance.bg_modes.solid'),
        ];
        $dataSaverAttached = extension_active('data_saver');
        $context['dataSaverAttached'] = $dataSaverAttached;
        $context['dataSaverLevels'] = [
            'off' => __('maintenance.data_saver_levels.off'),
            'low' => __('maintenance.data_saver_levels.low'),
            'medium' => __('maintenance.data_saver_levels.medium'),
            'high' => __('maintenance.data_saver_levels.high'),
            'auto' => __('maintenance.data_saver_levels.auto'),
        ];

        $csrfToken = (string)($context['csrfToken'] ?? '');
        if ($csrfToken === '' && class_exists(CsrfMiddleware::class)) {
            $csrfToken = CsrfMiddleware::getToken();
        }
        $context['csrfToken'] = $csrfToken;

        $context['statusCode'] = $statusCode;
        $context['timestamp'] = (string)($context['timestamp'] ?? date('Y-m-d H:i:s T'));
        $context['correlationId'] = (string)($context['correlationId'] ?? ('ERR-' . strtoupper(substr(hash('sha256', (string)hrtime(true) . (string)microtime()), 0, 12))));

        $context['themeModeClass'] = ($mode === 'light') ? 'light' : 'dark';
        $context['safeAccentClass'] = 'accent-' . $accent;
        $resolvedTitle = (string)($context['pageTitle'] ?? ($context['title'] ?? match ($statusCode) {
            403 => __('errors.forbidden'),
            404 => __('messages.not_found_404'),
            500 => __('messages.server_error'),
            default => __('errors.error'),
        }));
        $resolvedContent = (string)($context['pageContent'] ?? ($context['message'] ?? match ($statusCode) {
            403 => __('auth.forbidden'),
            404 => __('errors.not_found_404_subtitle'),
            500 => __('errors.internal_error'),
            default => '',
        }));
        $context['resolvedTitle'] = $resolvedTitle;
        $context['resolvedContent'] = $resolvedContent;
        $context['resolvedSubtitle'] = $resolvedContent;
        $context['fullPageTitle'] = $resolvedTitle . ' — ' . $siteName;

        $debugDetails = $context['debugDetails'] ?? null;
        $context['rawErrorPayload'] = implode(PHP_EOL, [
            __('admin.error_page.status_code') . ': ' . $statusCode,
            __('admin.error_page.title_label') . ': ' . $resolvedTitle,
            __('admin.error_page.message_label') . ': ' . $resolvedContent,
            __('admin.error_page.timestamp') . ': ' . $context['timestamp'],
            __('admin.error_page.request_uri') . ': ' . $context['requestUri'],
            __('admin.common.correlation_id') . ': ' . $context['correlationId'],
        ]);
        $context['rawTracePayload'] = ($debugDetails !== null && is_array($debugDetails))
            ? __('admin.error_page.file') . ': ' . ($debugDetails['file'] ?? '') . ':' . ($debugDetails['line'] ?? '') . PHP_EOL . PHP_EOL . __('admin.error_page.technical_details') . ':' . PHP_EOL . ($debugDetails['raw'] ?? '')
            : '';

        $context['returnTo'] = $requestUri !== '' ? $requestUri : route('forum.index');
        $context['loginUrl'] = route('login') . '?return_to=' . urlencode($context['returnTo']);
        $context['registerUrl'] = route('register');
        $context['topicsUrl'] = route('threads.index');

        return $context;
    }
}
