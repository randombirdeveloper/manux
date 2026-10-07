<?php

declare(strict_types=1);

namespace App\Adapters\Routing;

use App\Core\Routing\RouteCatalog;
use App\Core\Routing\RouteDefinition;

final class LocalizedRouteExpander
{
    public function expand(array $mappedRoute): array
    {
        $definition = $mappedRoute['definition'] ?? null;
        if ($definition instanceof RouteDefinition) {
            $catalog = RouteCatalog::getDefaultInstance();
            if (!$catalog->has($definition->getName())) {
                $catalog->register($definition);
            }
            $paths = $catalog->getPathResolver()->resolveRegistrationPaths($definition);
            $expanded = [];
            foreach ($paths as $path) {
                $copy = $mappedRoute;
                $copy['path'] = $path;
                $expanded[] = $copy;
            }
            return $expanded;
        }

        return [$mappedRoute];
    }
}
