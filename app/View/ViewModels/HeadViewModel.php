<?php

declare(strict_types=1);

namespace App\View\ViewModels;

use App\Core\Config;
use App\Http\Middlewares\CsrfMiddleware;
use App\Services\ThemeResolutionService;

final readonly class HeadViewModel
{
    public string $pageTitle;
    public string $siteTitle;
    public string $fullTitle;
    public string $locale;
    public string $themeMode;
    public string $themeAccent;
    public string $accentClass;
    public string $fontPreset;
    public string $categoryViewMode;
    public string $threadsViewMode;
    public string $csrfToken;
    public int $currentUserId;
    public int $tenantId;
    public string $currentRouteName;
    public string $cdnUrl;
    public string $sitemapUrl;
    public array $clientConfig;

    public function __construct(
        ?string $title = null,
        ?string $currentRoute = null,
        ?string $locale = null,
        ?int $userId = null,
        ?int $tenantId = null,
        ?ThemeResolutionService $themeResolver = null
    ) {
        $this->locale = $locale ?? (string)($_SESSION['locale'] ?? ($_GET['lang'] ?? 'tr'));
        $this->siteTitle = (string)Config::get('app.name', 'Manux');
        $rawTitle = trim(localized_value((string)$title, $this->locale));
        $this->pageTitle = ($rawTitle !== '' && $rawTitle !== $this->siteTitle) ? $rawTitle : '';
        $this->fullTitle = $this->pageTitle !== '' ? "{$this->pageTitle} - {$this->siteTitle}" : $this->siteTitle;

        $resolver = $themeResolver ?? new ThemeResolutionService();
        $this->currentUserId = $userId ?? (int)($_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? ($_SESSION['auth_user_id'] ?? 0)));
        $this->tenantId = $tenantId ?? (int)($_SESSION['tenant_id'] ?? 0);

        $resolvedTenantId = $this->tenantId > 0 ? (string)$this->tenantId : 'default';
        $themeDefaults = $resolver->resolveThemeDefaults($resolvedTenantId, $this->currentUserId > 0 ? $this->currentUserId : null);
        $this->themeMode = (string)($themeDefaults['mode'] ?? 'dark');
        $this->themeAccent = (string)($themeDefaults['accent'] ?? 'crimson');
        $this->fontPreset = (string)($themeDefaults['font_preset'] ?? 'modern');

        $rawCatMode = (string)($_COOKIE['category_view_mode'] ?? '');
        $this->categoryViewMode = ($rawCatMode === 'single' || $rawCatMode === 'list') ? 'single' : 'double';
        $rawThreadsMode = (string)($_COOKIE['threads_view_mode'] ?? '');
        $this->threadsViewMode = $rawThreadsMode === 'double' ? 'double' : 'single';

        $isCustomHex = (bool)preg_match('/^#[0-9a-fA-F]{6}$/', $this->themeAccent);
        $this->accentClass = $isCustomHex ? 'accent-custom' : 'accent-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $this->themeAccent);

        $this->csrfToken = class_exists(CsrfMiddleware::class) ? CsrfMiddleware::getToken() : '';
        $this->currentRouteName = $currentRoute ?? (string)($_SERVER['REQUEST_URI'] ?? '');
        $this->cdnUrl = (string)Config::get('media.cdn.url', '');
        $this->sitemapUrl = function_exists('route') ? (string)route('seo.sitemap') : '';

        $this->clientConfig = [
            'routes' => [
                'login' => function_exists('route') ? (string)route('login') : '',
                'register' => function_exists('route') ? (string)route('register') : '',
                'home' => function_exists('route') ? (string)route('forum.index') : '',
            ],
            'api' => [
                'feedDiscover' => $this->resolveRoutePath('api.v1.get.feed.discover', '/api/v1/feed/discover'),
                'feedEvents' => $this->resolveRoutePath('api.v1.post.feed.events', '/api/v1/feed/events'),
                'feedFeedback' => $this->resolveRoutePath('api.v1.post.feed.feedback', '/api/v1/feed/feedback'),
                'userFeedPreferences' => $this->resolveRoutePath('api.v1.put.user.feed-preferences', '/api/v1/user/feed-preferences'),
                'userFeedReset' => $this->resolveRoutePath('api.v1.post.user.feed-preferences.reset-learning', '/api/v1/user/feed-preferences/reset-learning'),
                'notifications' => $this->resolveRoutePath('api.v1.get.notifications', '/api/v1/notifications'),
                'notificationsMarkAllRead' => $this->resolveRoutePath('api.v1.post.notifications.mark_all_read', '/api/v1/notifications/mark-all-read'),
                'notificationsUnreadCount' => $this->resolveRoutePath('api.v1.get.notifications.unread_count', '/api/v1/notifications/unread-count'),
                'searchInstant' => $this->resolveRoutePath('api.v1.get.search.instant', '/api/v1/search/instant'),
                'markdownPreview' => $this->resolveRoutePath('api.v1.post.markdown.preview', '/api/v1/markdown/preview'),
                'themePreferences' => $this->resolveRoutePath('api.v1.put.user.theme.preferences', '/api/v1/user/theme-preferences'),
                'attachments' => $this->resolveRoutePath('api.v1.attachments.store', '/api/v1/attachments'),
                'webVitals' => $this->resolveRoutePath('api.v1.post.telemetry.web_vitals', '/api/v1/telemetry/web-vitals'),
            ],
            'themeDefaults' => $themeDefaults,
        ];
    }

    private function resolveRoutePath(string $routeName, string $fallback = ''): string
    {
        if (class_exists(\App\Core\Routing\RouteCatalog::class) && \App\Core\Routing\RouteCatalog::getDefaultInstance()->has($routeName)) {
            return (string)route_path($routeName);
        }
        return $fallback;
    }

    public function getAppConfigJson(): string
    {
        return htmlspecialchars(
            (string)json_encode($this->clientConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}
