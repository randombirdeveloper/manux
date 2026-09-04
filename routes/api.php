<?php

declare(strict_types=1);

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Core\Container;
use App\Core\Routing\RouteRegistrar;
use App\Http\Router;

if (isset($router) && $router instanceof Router) {
    $routeContainer = Container::getInstance();
    $principalAuthorization = $routeContainer->has(PrincipalAuthorizationInterface::class)
        ? $routeContainer->get(PrincipalAuthorizationInterface::class)
        : null;

    $registrar = new RouteRegistrar($router, null, $principalAuthorization);
    $registrar->registerApiRoutes();
}
