<?php

declare(strict_types=1);

use App\Http\Router;
use App\Http\Middlewares\RoutePermissionMiddleware;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Core\Container;

$routeContainer = Container::getInstance();
$routeRegistry = require __DIR__ . '/route_registry.php';
$supportedLocales = ['en', 'tr', 'de'];

foreach ($routeRegistry as $routeDef) {
    if (($routeDef['scope'] ?? 'web') !== 'web') {
        continue;
    }

    $pluginName = $routeDef['plugin'] ?? null;
    if (is_string($pluginName) && $pluginName !== '') {
        if (!\App\Plugins\PluginManager::isPluginAttached($pluginName)) {
            continue;
        }
    }

    $methods = $routeDef['methods'] ?? ['GET'];
    $callback = $routeDef['callback'];
    $middlewares = $routeDef['middlewares'] ?? [];
    $permission = $routeDef['permission'] ?? null;
    if (is_string($permission) && $permission !== '') {
        array_unshift($middlewares, new RoutePermissionMiddleware($permission));
    }

    $prefixHref = $routeDef['prefix_href'] ?? '';
    $childHref = $routeDef['href'] ?? '';
    $fallbackPrefixSlug = $routeDef['prefix_slug'] ?? '';
    $fallbackChildSlug = $routeDef['slug'] ?? '';

    $pathsToRegister = [];

    foreach ($supportedLocales as $locale) {
        $prefix = $prefixHref !== '' ? __($prefixHref, [], $locale) : '';
        if ($prefix === $prefixHref) {
            $prefix = $fallbackPrefixSlug;
        }

        $child = $childHref !== '' ? __($childHref, [], $locale) : '';
        if ($child === $childHref) {
            $child = $fallbackChildSlug;
        }

        $fullPath = '/' . trim(trim($prefix, '/') . '/' . trim($child, '/'), '/');
        if ($fullPath === '//') {
            $fullPath = '/';
        }

        $pathsToRegister[$fullPath] = true;
    }

    foreach (array_keys($pathsToRegister) as $path) {
        foreach ($methods as $method) {
            $methodLower = strtolower($method);
            if (method_exists($router, $methodLower)) {
                $router->{$methodLower}($path, $callback, $middlewares);
            }
        }
    }
}

if (isset($router)) {
    $router->get('/test-500', function() {
        throw new \Exception("Bu bir 500/505 test hatasıdır! Sayfa tasarımını canlı inceleyebilirsiniz.");
    });
}

