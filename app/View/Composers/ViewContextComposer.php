<?php

declare(strict_types=1);

namespace App\View\Composers;

final class ViewContextComposer
{
    private static array $keyCache = [];

    public static function compose(string $templateOrPath, array $data): array
    {
        $key = self::normalizeKey($templateOrPath);
        $data['_get'] = $_GET;
        $data['_post'] = $_POST;
        $data['_session'] = $_SESSION ?? [];
        $data['_cookie'] = $_COOKIE;
        $data['_server'] = $_SERVER;

        if (str_starts_with($key, 'components/')) {
            return $data;
        }
        if (str_starts_with($key, 'layouts/') || str_starts_with($key, 'errors/') || $key === 'maintenance/index') {
            return LayoutViewComposer::compose($key, $data);
        }
        if (str_starts_with($key, 'partials/')) {
            if ($key === 'partials/postbit') {
                return PostbitViewComposer::compose($key, $data);
            }
            if (str_starts_with($key, 'partials/profile')) {
                return UserViewComposer::compose($key, $data);
            }
            if ($key === 'partials/sidebar' || str_starts_with($key, 'partials/widgets/') || $key === 'partials/feed-widget') {
                return WidgetViewComposer::compose($key, $data);
            }
            $data = PartialViewComposer::compose($key, $data);
            if (str_starts_with($key, 'partials/header')) {
                $data = HeaderViewComposer::compose($key, $data);
            }
            return $data;
        }
        if (str_starts_with($key, 'admin/')) {
            return AdminPageViewComposer::compose($key, $data);
        }
        if (str_starts_with($key, 'plugin:') || str_starts_with($key, 'ns:')) {
            return PluginViewComposer::compose($key, $data);
        }
        if (str_starts_with($key, 'user/')) {
            return UserViewComposer::compose($key, $data);
        }
        if (str_starts_with($key, 'threads/')) {
            return ThreadViewComposer::compose($key, $data);
        }
        if ($key === 'categories/show') {
            return CategoryViewComposer::compose($key, $data);
        }
        if ($key === 'notifications/index') {
            return NotificationViewComposer::compose($key, $data);
        }
        if ($key === 'gamification/leaderboard') {
            return GamificationViewComposer::compose($key, $data);
        }

        return $data;
    }

    public static function normalizeKey(string $templateOrPath): string
    {
        if (isset(self::$keyCache[$templateOrPath])) {
            return self::$keyCache[$templateOrPath];
        }

        $normalized = str_replace('\\', '/', trim($templateOrPath));
        $normalized = preg_replace('/\.(php|twig)$/', '', $normalized) ?? $normalized;

        if (preg_match('#app/Plugins/([^/]+)/Resources/views/(.+)$#', $normalized, $matches) === 1) {
            return self::$keyCache[$templateOrPath] = 'plugin:' . $matches[1] . ':' . ltrim($matches[2], '/');
        }

        if (str_contains($normalized, '::')) {
            return self::$keyCache[$templateOrPath] = 'ns:' . $normalized;
        }

        if (preg_match('#themes/[^/]+/(?:templates/)?(.+)$#', $normalized, $matches) === 1) {
            return self::$keyCache[$templateOrPath] = ltrim($matches[1], '/');
        }

        $normalized = ltrim($normalized, '/');
        if (str_starts_with($normalized, 'templates/')) {
            $normalized = substr($normalized, 10);
        }

        return self::$keyCache[$templateOrPath] = $normalized;
    }
}
