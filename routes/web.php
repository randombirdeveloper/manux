<?php

declare(strict_types=1);

use App\Core\Routing\RouteRegistrar;
use App\Http\Router;

if (isset($router) && $router instanceof Router) {
    $registrar = new RouteRegistrar($router);
    $registrar->registerWebRoutes();

    $webFallbackRoutes = [
        ['get', '/health', ['App\Http\Controllers\Api\HealthCheckController', 'health']],
        ['get', '/liveness', ['App\Http\Controllers\Api\HealthCheckController', 'liveness']],
        ['get', '/readiness', ['App\Http\Controllers\Api\HealthCheckController', 'readiness']],
        ['get', '/forgot-password', ['App\Http\Controllers\Web\AuthWebController', 'showForgotPassword']],
        ['post', '/forgot-password', ['App\Http\Controllers\Web\AuthWebController', 'forgotPassword']],
        ['get', '/reset-password', ['App\Http\Controllers\Web\AuthWebController', 'showResetPassword']],
        ['post', '/reset-password', ['App\Http\Controllers\Web\AuthWebController', 'resetPassword']],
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
        if (method_exists($router, 'hasRoute') && $router->hasRoute($method, $path)) {
            continue;
        }
        if (method_exists($router, $method)) {
            $router->{$method}($path, $handler);
        }
    }
}
