<?php

declare(strict_types=1);

use App\Core\Routing\RouteRegistrar;
use App\Http\Router;

if (isset($router) && $router instanceof Router) {
    $registrar = new RouteRegistrar($router);
    $registrar->registerWebRoutes();

    $router->get('/forgot-password', ['App\Http\Controllers\Web\AuthWebController', 'showForgotPassword']);
    $router->post('/forgot-password', ['App\Http\Controllers\Web\AuthWebController', 'forgotPassword']);
    $router->get('/reset-password', ['App\Http\Controllers\Web\AuthWebController', 'showResetPassword']);
    $router->post('/reset-password', ['App\Http\Controllers\Web\AuthWebController', 'resetPassword']);
}

if (isset($router) && in_array((string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production'), ['local', 'development', 'testing'], true)) {
    $router->get('/test-500', function() {
        throw new \RuntimeException((string)__('errors.internal_error'));
    });
}

