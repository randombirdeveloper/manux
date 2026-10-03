<?php

declare(strict_types=1);

namespace App\Core\Routing\Export;

use App\Core\Routing\RouteCatalog;

final class PermissionMatrixExporter implements ExporterInterface
{
    public function export(RouteCatalog $catalog): array
    {
        $catalog->ensureLoaded();
        $routes = $catalog->all();

        $matrix = [];
        $unprotectedRoutes = [];
        $securedRouteCount = 0;

        foreach ($routes as $name => $definition) {
            $permission = $definition->getPermission();
            $scope = $definition->getScope()->value;
            $plugin = $definition->getPlugin();
            $authenticated = $definition->isAuthenticated();

            if ($permission !== null && $permission !== '') {
                $securedRouteCount++;
                if (!isset($matrix[$permission])) {
                    $domain = explode('.', $permission)[0];
                    $matrix[$permission] = [
                        'permission' => $permission,
                        'domain' => $domain,
                        'routes' => [],
                        'scopes' => [],
                        'plugins' => [],
                    ];
                }

                $matrix[$permission]['routes'][] = $name;
                if (!in_array($scope, $matrix[$permission]['scopes'], true)) {
                    $matrix[$permission]['scopes'][] = $scope;
                }
                if ($plugin !== null && $plugin !== '' && !in_array($plugin, $matrix[$permission]['plugins'], true)) {
                    $matrix[$permission]['plugins'][] = $plugin;
                }
            } elseif ($authenticated) {
                $securedRouteCount++;
            } else {
                $unprotectedRoutes[] = [
                    'name' => $name,
                    'scope' => $scope,
                    'methods' => $definition->getMethods(),
                ];
            }
        }

        ksort($matrix);

        return [
            'version' => '1.0.0',
            'generated_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'total_permissions' => count($matrix),
            'total_secured_routes' => $securedRouteCount,
            'permissions' => array_values($matrix),
            'unprotected_routes' => $unprotectedRoutes,
        ];
    }

    public function getDefaultFilename(): string
    {
        return 'docs/permission-matrix.json';
    }
}
