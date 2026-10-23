<?php

declare(strict_types=1);

use App\Core\Container;
use App\I18n\Translator;

if (!function_exists('is_https')) {
    function is_https(?\Psr\Http\Message\ServerRequestInterface $request = null): bool
    {
        $serverParams = $request?->getServerParams() ?? $_SERVER;

        if (isset($serverParams['HTTPS']) && ($serverParams['HTTPS'] === 'on' || $serverParams['HTTPS'] === '1')) {
            return true;
        }

        if (isset($serverParams['SERVER_PORT']) && (int)$serverParams['SERVER_PORT'] === 443) {
            return true;
        }

        if ($request !== null && strtolower($request->getUri()->getScheme()) === 'https') {
            return true;
        }

        $remoteAddr = (string)($serverParams['REMOTE_ADDR'] ?? '127.0.0.1');
        $ipResolver = new \App\Security\ClientIpResolver();
        if ($ipResolver->isTrustedProxy($remoteAddr)) {
            $proto = $request?->getHeaderLine('X-Forwarded-Proto')
                ?: ($serverParams['HTTP_X_FORWARDED_PROTO'] ?? ($serverParams['HTTP_X_FORWARDED_SCHEME'] ?? ''));
            if ($proto !== '') {
                $protos = explode(',', $proto);
                if (strtolower(trim($protos[0])) === 'https') {
                    return true;
                }
            }

            $forwardedSsl = $request?->getHeaderLine('X-Forwarded-Ssl') ?: ($serverParams['HTTP_X_FORWARDED_SSL'] ?? '');
            if (strtolower((string)$forwardedSsl) === 'on') {
                return true;
            }

            $frontEndHttps = $request?->getHeaderLine('Front-End-Https') ?: ($serverParams['HTTP_FRONT_END_HTTPS'] ?? '');
            if (strtolower((string)$frontEndHttps) === 'on') {
                return true;
            }

            $forwardedPort = $request?->getHeaderLine('X-Forwarded-Port') ?: ($serverParams['HTTP_X_FORWARDED_PORT'] ?? '');
            if ((int)$forwardedPort === 443) {
                return true;
            }

            $cfVisitor = $request?->getHeaderLine('CF-Visitor') ?: ($serverParams['HTTP_CF_VISITOR'] ?? '');
            if ($cfVisitor !== '') {
                $visitor = json_decode((string)$cfVisitor, true);
                if (is_array($visitor) && ($visitor['scheme'] ?? '') === 'https') {
                    return true;
                }
            }
        }

        if (isset($_ENV['FORCE_HTTPS']) && filter_var($_ENV['FORCE_HTTPS'], FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        $appUrl = (string)(getenv('APP_URL') ?: '');
        if (str_starts_with(strtolower($appUrl), 'https://')) {
            return true;
        }

        return false;
    }
}

if (!function_exists('site_url')) {
    function site_url(string $path = ''): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//') || str_starts_with($path, '#')) {
            return $path;
        }

        $remoteAddr = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $ipResolver = new \App\Security\ClientIpResolver();
        $isTrusted = $ipResolver->isTrustedProxy($remoteAddr);

        $host = '';
        if ($isTrusted && !empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
            $forwardedHosts = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_HOST']);
            $host = trim($forwardedHosts[0]);
        }
        if ($host !== '' && preg_match('/^[a-zA-Z0-9.\-]+(?::\d{1,5})?$/', $host) !== 1) {
            $host = '';
        }

        if ($host !== '') {
            $scheme = is_https() ? 'https://' : 'http://';
            $baseUrl = rtrim($scheme . $host, '/');
        } else {
            $configuredAppUrl = trim((string)($_ENV['APP_URL'] ?? (getenv('APP_URL') !== false ? getenv('APP_URL') : '')));
            if ($configuredAppUrl !== '') {
                $baseUrl = rtrim($configuredAppUrl, '/');
            } else {
                if (!empty($_SERVER['HTTP_HOST'])) {
                    $host = trim((string)$_SERVER['HTTP_HOST']);
                    if ($host !== '' && preg_match('/^[a-zA-Z0-9.\-]+(?::\d{1,5})?$/', $host) === 1) {
                        $scheme = is_https() ? 'https://' : 'http://';
                        $baseUrl = rtrim($scheme . $host, '/');
                    }
                }
                if (!isset($baseUrl)) {
                    $settingsManager = (function_exists('app') && app()->has(\App\Settings\SettingsSchemaManager::class))
                        ? app(\App\Settings\SettingsSchemaManager::class)
                        : new \App\Settings\SettingsSchemaManager();
                    $baseUrl = rtrim((string)$settingsManager->getSetting('site_url', 'http://localhost:8080'), '/');
                }
            }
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

if (!function_exists('service_endpoint')) {
    function service_endpoint(string $key, array $params = [], ?int $tenantId = null): string
    {
        return \App\Infrastructure\Services\ServiceEndpointResolver::getDefaultInstance()->resolve($key, $tenantId, $params);
    }
}
