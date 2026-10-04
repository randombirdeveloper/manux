<?php

declare(strict_types=1);

namespace App\Plugins\Routing;

use App\Http\Router;
use App\Plugins\PluginInterface;
use App\Plugins\PluginStateRegistry;

final class PluginRouteRegistrar
{
    public function registerRoutes(Router $router, array $plugins, PluginStateRegistry $stateRegistry): void
    {
        foreach ($plugins as $plugin) {
            if (!$plugin instanceof PluginInterface || !method_exists($plugin, 'registerRoutes')) {
                continue;
            }

            $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : '';
            $name = $plugin->getName();

            if ($stateRegistry->isPluginDisabled($slug, $plugin) || $stateRegistry->isPluginDisabled($name, $plugin)) {
                continue;
            }

            $plugin->registerRoutes($router);
        }
    }
}
