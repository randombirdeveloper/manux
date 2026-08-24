<?php

declare(strict_types=1);

use App\Http\Router;

/** @var Router $router */

$routeRegistry = require __DIR__ . '/route_registry.php';
$supportedLocales = ['en', 'tr', 'de'];

foreach ($routeRegistry as $routeDef) {
    $methods = $routeDef['methods'] ?? ['GET'];
    $callback = $routeDef['callback'];
    $middlewares = $routeDef['middlewares'] ?? [];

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
