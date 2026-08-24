<?php

declare(strict_types=1);

use App\Http\Router;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Controllers\HealthController;
use App\GraphQL\GraphQLController;
use App\Metrics\MetricsCollector;

/** @var Router $router */

$router->get('/', function (Psr7Request $request) {
    return new Psr7Response(200, ['Content-Type' => 'application/json'], json_encode([
        'status' => 'success',
        'message' => __('messages.framework_active'),
        'version' => '3.0.0-enterprise'
    ], JSON_UNESCAPED_UNICODE));
});

$router->get('/healthz', [HealthController::class, 'healthz']);
$router->get('/readyz', [HealthController::class, 'readyz']);

$router->get('/metrics', function () {
    $collector = new MetricsCollector();
    return $collector->toResponse();
});

$router->post('/graphql', [GraphQLController::class, 'handle']);
