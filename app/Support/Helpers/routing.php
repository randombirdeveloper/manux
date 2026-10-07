<?php

declare(strict_types=1);

use App\Core\Container;
use App\I18n\Translator;

if (!function_exists('site_url')) {
    function site_url(string $path = ''): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//') || str_starts_with($path, '#')) {
            return $path;
        }

        if (isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== '') {
            $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
            $baseUrl = rtrim($scheme . $_SERVER['HTTP_HOST'], '/');
        } elseif (getenv('APP_URL') !== false && getenv('APP_URL') !== '') {
            $baseUrl = rtrim((string)getenv('APP_URL'), '/');
        } else {
            $settingsManager = (function_exists('app') && app()->has(\App\Settings\SettingsSchemaManager::class))
                ? app(\App\Settings\SettingsSchemaManager::class)
                : new \App\Settings\SettingsSchemaManager();
            $baseUrl = rtrim((string)$settingsManager->getSetting('site_url', 'http://localhost:8080'), '/');
        }
        $path = ltrim($path, '/');
        return $path === '' ? $baseUrl : "{$baseUrl}/{$path}";
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        return site_url($path);
    }
}

if (!function_exists('admin_prefix')) {
    function admin_prefix(): string
    {
        $defaultPrefix = \App\Domain\Enums\RouteScope::ADMIN->value;
        $settingKey = \App\Domain\Enums\SettingKey::ADMIN_ROUTE_PREFIX->value;
        if (function_exists('app')) {
            $container = app();
            if ($container instanceof \App\Core\Container && $container->has(\App\Settings\SettingsSchemaManager::class)) {
                $settingsManager = $container->get(\App\Settings\SettingsSchemaManager::class);
                $prefix = (string)$settingsManager->getSetting($settingKey, $defaultPrefix);
                $prefix = trim($prefix, '/');
                return $prefix !== '' ? $prefix : $defaultPrefix;
            }
        }
        $settingsManager = new \App\Settings\SettingsSchemaManager();
        $prefix = (string)$settingsManager->getSetting($settingKey, $defaultPrefix);
        $prefix = trim($prefix, '/');
        return $prefix !== '' ? $prefix : $defaultPrefix;
    }
}

if (!function_exists('admin_dir')) {
    function admin_dir(): string
    {
        return admin_prefix();
    }
}

if (!function_exists('admin_url')) {
    function admin_url(string $path = ''): string
    {
        $prefix = admin_prefix();
        if ($prefix === \App\Domain\Enums\RouteScope::ADMIN->value && function_exists('route')) {
            $catalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
            if ($path === '' || $path === '/') {
                return route('admin.dashboard');
            }
            if ($catalog->has('admin.' . $path)) {
                return route('admin.' . $path);
            }
            if ($catalog->has($path)) {
                return route($path);
            }
        }

        $path = ltrim($path, '/');
        $fullPath = $path !== '' ? "{$prefix}/{$path}" : $prefix;
        return site_url($fullPath);
    }
}

if (!function_exists('route')) {
    function route(string $name, array $params = [], ?string $locale = null): string
    {
        return \App\Core\Routing\RouteCatalog::getDefaultInstance()->resolveUrl($name, $params, $locale);
    }
}

if (!function_exists('route_path')) {
    function route_path(string $name, array $params = [], ?string $locale = null): string
    {
        $url = route($name, $params, $locale);
        return (string)(parse_url($url, PHP_URL_PATH) ?? '/');
    }
}

if (!function_exists('thread_url')) {
    function thread_url(object|array|int $thread, array $queryParams = [], ?string $anchor = null, ?string $locale = null): string
    {
        return \App\Services\ThreadUrlGenerator::url($thread, $queryParams, $anchor, $locale);
    }
}

if (!function_exists('redirect')) {
    function redirect(string $to, array $params = [], int $status = 302, ?string $locale = null): \App\Http\RedirectResponse
    {
        return \App\Http\RedirectResponse::to($to, $params, $status, $locale);
    }
}

if (!function_exists('redirector')) {
    function redirector(): \App\Http\Redirector
    {
        return new \App\Http\Redirector();
    }
}

if (!function_exists('redirect_route')) {
    function redirect_route(string $name, array $params = [], int $status = 302, ?string $locale = null): \App\Http\RedirectResponse
    {
        return \App\Http\RedirectResponse::route($name, $params, $status, $locale);
    }
}

if (!function_exists('endpoint_url')) {
    function endpoint_url(string $key, array $params = []): string
    {
        return \App\Core\Routing\EndpointResolver::getDefaultInstance()->url($key, $params);
    }
}

if (!function_exists('endpoint_resolve')) {
    function endpoint_resolve(string $key, array $params = []): string
    {
        return \App\Core\Routing\EndpointResolver::getDefaultInstance()->resolve($key, $params);
    }
}
