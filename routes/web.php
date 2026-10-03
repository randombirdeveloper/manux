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
    ];

    $appEnv = strtolower(trim((string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: (\App\Core\Config::get('app.env', 'production')))));
    $isLocalOrTesting = in_array($appEnv, ['local', 'development', 'testing'], true);

    if ($isLocalOrTesting) {
        $webFallbackRoutes[] = ['get', '/test/maintenance', ['App\Http\Controllers\Web\MaintenancePreviewWebController', 'show']];
        $webFallbackRoutes[] = ['get', '/test/500', ['App\Http\Controllers\Web\ErrorPreviewWebController', 'show500']];
        $webFallbackRoutes[] = ['get', '/test-500', ['App\Http\Controllers\Web\ErrorPreviewWebController', 'show500']];
        $webFallbackRoutes[] = ['get', '/test/404', ['App\Http\Controllers\Web\ErrorPreviewWebController', 'show404']];
        $webFallbackRoutes[] = ['get', '/test-404', ['App\Http\Controllers\Web\ErrorPreviewWebController', 'show404']];
        $webFallbackRoutes[] = ['get', '/test/403', ['App\Http\Controllers\Web\ErrorPreviewWebController', 'show403']];
        $webFallbackRoutes[] = ['get', '/test-403', ['App\Http\Controllers\Web\ErrorPreviewWebController', 'show403']];
    }

    foreach ($webFallbackRoutes as [$method, $path, $handler]) {
        if (method_exists($router, $method)) {
            $router->{$method}($path, $handler);
        }
    }
}
