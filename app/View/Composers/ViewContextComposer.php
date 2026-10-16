<?php

declare(strict_types=1);

namespace App\View\Composers;

final class ViewContextComposer
{
    public static function compose(string $templateOrPath, array $data): array
    {
        $key = self::normalizeKey($templateOrPath);
        $data['_get'] = $_GET;
        $data['_post'] = $_POST;
        $data['_session'] = $_SESSION ?? [];
        $data['_cookie'] = $_COOKIE;
        $data['_server'] = $_SERVER;
        $data = LayoutViewComposer::compose($key, $data);
        $data = PartialViewComposer::compose($key, $data);
        $data = WidgetViewComposer::compose($key, $data);
        $data = PostbitViewComposer::compose($key, $data);
        $data = UserViewComposer::compose($key, $data);
        $data = AdminPageViewComposer::compose($key, $data);
        $data = PluginViewComposer::compose($key, $data);
        return $data;
    }

    public static function normalizeKey(string $templateOrPath): string
    {
        $normalized = str_replace('\\', '/', trim($templateOrPath));
        $normalized = preg_replace('/\.(php|twig)$/', '', $normalized) ?? $normalized;

        if (preg_match('#app/Plugins/([^/]+)/Resources/views/(.+)$#', $normalized, $matches) === 1) {
            return 'plugin:' . $matches[1] . ':' . ltrim($matches[2], '/');
        }

        if (str_contains($normalized, '::')) {
            return 'ns:' . $normalized;
        }

        if (preg_match('#themes/[^/]+/(?:templates/)?(.+)$#', $normalized, $matches) === 1) {
            return ltrim($matches[1], '/');
        }

        $normalized = ltrim($normalized, '/');
        if (str_starts_with($normalized, 'templates/')) {
            $normalized = substr($normalized, 10);
        }

        return $normalized;
    }
}
