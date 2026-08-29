<?php

declare(strict_types=1);

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Core\Container;
use App\Http\Middlewares\ApiAuthMiddleware;
use App\Http\Middlewares\ApiPermissionMiddleware;
use App\Http\Middlewares\TenantContextMiddleware;

$routeContainer = Container::getInstance();
$principalAuthorization = $routeContainer->get(PrincipalAuthorizationInterface::class);
$routeRegistry = require __DIR__ . '/route_registry.php';

foreach ($routeRegistry as $routeDefinition) {
    if (($routeDefinition['scope'] ?? 'web') !== 'api') {
        continue;
    }

    $pluginName = $routeDefinition['plugin'] ?? null;
    if (is_string($pluginName) && $pluginName !== '') {
        if (!\App\Plugins\PluginManager::isPluginAttached($pluginName)) {
            continue;
        }
    }

    $middlewares = [];
    if (($routeDefinition['authenticated'] ?? false) === true) {
        $middlewares[] = ApiAuthMiddleware::class;
    }
    $middlewares[] = TenantContextMiddleware::class;

    $permission = $routeDefinition['permission'] ?? null;
    if (is_string($permission) && $permission !== '') {
        $middlewares[] = new ApiPermissionMiddleware($permission, $principalAuthorization);
    }

    foreach ($routeDefinition['methods'] as $method) {
        $registrationMethod = strtolower((string)$method);
        if (method_exists($router, $registrationMethod)) {
            $router->{$registrationMethod}(
                (string)$routeDefinition['path'],
                $routeDefinition['callback'],
                $middlewares
            );
        }
    }
}
