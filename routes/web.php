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

    $hrefKey = $routeDef['href'] ?? null;
    $fallbackSlug = $routeDef['slug'] ?? '/';

    $pathsToRegister = [];

    if ($hrefKey) {
        foreach ($supportedLocales as $locale) {
            $translated = __($hrefKey, [], $locale);
            if ($translated !== $hrefKey && !empty($translated)) {
                $pathsToRegister[$translated] = true;
            }
        }
    }

    if (empty($pathsToRegister)) {
        $pathsToRegister[$fallbackSlug] = true;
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
