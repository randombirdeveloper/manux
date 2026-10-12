<?php

declare(strict_types=1);

namespace App\Application\Inventory;

final class ApiEndpointAnalyzer
{
    public function __construct(
        private readonly string $manifestPath
    ) {
    }

    public function analyze(): array
    {
        if (!file_exists($this->manifestPath)) {
            return [
                'status' => 'error',
                'message' => 'routes.manifest.json not found',
                'total_routes' => 0,
            ];
        }

        $content = (string)file_get_contents($this->manifestPath);
        $manifest = json_decode($content, true);
        if (!is_array($manifest)) {
            return [
                'status' => 'error',
                'message' => 'Invalid manifest JSON',
                'total_routes' => 0,
            ];
        }

        $routes = (array)($manifest['routes'] ?? []);
        $v1Routes = [];
        $v2Routes = [];
        $v3Routes = [];
        $otherApiRoutes = [];
        $webRoutes = [];
        $authCount = 0;
        $permCount = 0;
        $methodsCount = [];

        foreach ($routes as $route) {
            $path = (string)($route['path'] ?? '');
            $scope = (string)($route['scope'] ?? 'web');
            $methods = (array)($route['methods'] ?? ['GET']);
            $isAuth = !empty($route['authenticated']);
            $hasPerm = !empty($route['permission']);

            if ($isAuth) {
                $authCount++;
            }
            if ($hasPerm) {
                $permCount++;
            }

            foreach ($methods as $method) {
                $method = strtoupper((string)$method);
                $methodsCount[$method] = ($methodsCount[$method] ?? 0) + 1;
            }

            if ($scope === 'api' || str_starts_with($path, '/api/')) {
                if (str_starts_with($path, '/api/v1/')) {
                    $v1Routes[] = $route;
                } elseif (str_starts_with($path, '/api/v2/')) {
                    $v2Routes[] = $route;
                } elseif (str_starts_with($path, '/api/v3/')) {
                    $v3Routes[] = $route;
                } else {
                    $otherApiRoutes[] = $route;
                }
            } else {
                $webRoutes[] = $route;
            }
        }

        return [
            'status' => 'success',
            'version' => (string)($manifest['version'] ?? '1.0.0'),
            'total_routes' => count($routes),
            'summary' => [
                'api_total' => count($v1Routes) + count($v2Routes) + count($v3Routes) + count($otherApiRoutes),
                'api_v1' => count($v1Routes),
                'api_v2' => count($v2Routes),
                'api_v3' => count($v3Routes),
                'api_other' => count($otherApiRoutes),
                'web_total' => count($webRoutes),
                'authenticated_total' => $authCount,
                'with_permission_total' => $permCount,
                'methods' => $methodsCount,
            ],
            'routes_by_version' => [
                'v1' => $v1Routes,
                'v2' => $v2Routes,
                'v3' => $v3Routes,
                'other_api' => $otherApiRoutes,
            ],
        ];
    }
}
