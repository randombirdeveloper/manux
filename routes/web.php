<?php

declare(strict_types=1);

use App\GraphQL\GraphQLController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Web\AdminBuilderWebController;
use App\Http\Controllers\Web\ForumController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Router;
use App\Metrics\MetricsCollector;

/** @var Router $router */

$router->get('/', [ForumController::class, 'index']);

$router->get('/admin', [AdminBuilderWebController::class, 'dashboard']);
$router->get('/admin/builder/{slug}', [AdminBuilderWebController::class, 'builder']);
$router->get('/admin/themes/customize', [AdminBuilderWebController::class, 'customizer']);

$router->get('/healthz', [HealthController::class, 'healthz']);
$router->get('/readyz', [HealthController::class, 'readyz']);

$router->get('/metrics', function () {
    $collector = new MetricsCollector();
    return $collector->toResponse();
});

$router->post('/graphql', [GraphQLController::class, 'handle']);
