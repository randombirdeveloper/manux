<?php

declare(strict_types=1);

namespace App\Core\Routing;

final class RouteFileLoader
{
    public static function load(string $filePath, RouteScope $scope, ?string $prefix = null): array
    {
        if (!file_exists($filePath)) {
            return [];
        }

        $routes = require $filePath;
        if (!is_array($routes)) {
            return [];
        }

        $definitions = [];
        foreach ($routes as $route) {
            if ($route instanceof RouteDefinition) {
                $definitions[] = $route;
            } elseif (is_array($route)) {
                $definitions[] = RouteDefinition::fromArray($route, $scope, $prefix);
            }
        }

        return $definitions;
    }

    public static function loadForRouter(\App\Http\Router $router, string $filePath): void
    {
        if (!file_exists($filePath)) {
            return;
        }

        (static function (string $__path) use ($router): void {
            require $__path;
        })($filePath);
    }
}
