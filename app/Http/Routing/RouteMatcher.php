<?php

declare(strict_types=1);

namespace App\Http\Routing;

use Psr\Http\Message\ServerRequestInterface;

final class RouteMatcher
{
    public function match(
        string $method,
        string $uri,
        array $staticRoutes,
        array $dynamicRoutes,
        ServerRequestInterface $request
    ): ?array {
        $upperMethod = strtoupper($method);

        if (isset($staticRoutes[$uri])) {
            if (isset($staticRoutes[$uri][$upperMethod])) {
                return [
                    'route' => $staticRoutes[$uri][$upperMethod],
                    'request' => $request,
                    'matched_methods' => array_keys($staticRoutes[$uri]),
                ];
            }
            return [
                'route' => null,
                'request' => $request,
                'matched_methods' => array_keys($staticRoutes[$uri]),
            ];
        }

        $matchedMethods = [];
        foreach ($dynamicRoutes as $route) {
            if (preg_match($route['pattern'], $uri, $matches)) {
                if ($route['method'] === $upperMethod) {
                    $matchedRequest = $request;
                    foreach ($matches as $key => $value) {
                        if (is_string($key)) {
                            $matchedRequest = $matchedRequest->withAttribute($key, $value);
                        }
                    }
                    return [
                        'route' => $route,
                        'request' => $matchedRequest,
                        'matched_methods' => [$upperMethod],
                    ];
                }
                $matchedMethods[] = $route['method'];
            }
        }

        if (!empty($matchedMethods)) {
            return [
                'route' => null,
                'request' => $request,
                'matched_methods' => array_values(array_unique($matchedMethods)),
            ];
        }

        return null;
    }
}
