<?php

declare(strict_types=1);

use App\Core\Routing\RouteRegistrar;
use App\Http\Router;

if (isset($router) && $router instanceof Router) {
    $registrar = new RouteRegistrar($router);
    $registrar->registerWebRoutes();

    $webFallbackRoutes = [
        ['get', '/forgot-password', ['App\Http\Controllers\Web\AuthWebController', 'showForgotPassword']],
        ['post', '/forgot-password', ['App\Http\Controllers\Web\AuthWebController', 'forgotPassword']],
        ['get', '/reset-password', ['App\Http\Controllers\Web\AuthWebController', 'showResetPassword']],
        ['post', '/reset-password', ['App\Http\Controllers\Web\AuthWebController', 'resetPassword']],
        ['get', '/sitemap.xml', ['App\Http\Controllers\Web\SitemapWebController', 'index']],
        ['get', '/robots.txt', ['App\Http\Controllers\Web\SitemapWebController', 'robots']],
        ['get', '/test/maintenance', ['App\Http\Controllers\Web\MaintenancePreviewWebController', 'show']],
    ];

    foreach ($webFallbackRoutes as [$method, $path, $handler]) {
        if (method_exists($router, $method)) {
            $router->{$method}($path, $handler);
        }
    }
}

if (isset($router) && in_array((string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production'), ['local', 'development', 'testing'], true)) {
    $router->get('/test-500', function() {
        throw new \RuntimeException((string)__('errors.internal_error'));
    });
}
