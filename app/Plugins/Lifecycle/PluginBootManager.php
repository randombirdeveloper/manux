<?php

declare(strict_types=1);

namespace App\Plugins\Lifecycle;

use App\Core\Container;
use App\Core\View\ViewRegistry;
use App\Plugins\PluginInterface;
use App\Plugins\PluginStateRegistry;

final class PluginBootManager
{
    public function bootPlugins(array $plugins, Container $container, PluginStateRegistry $stateRegistry): void
    {
        $stateRegistry->loadDisabledPlugins();

        foreach ($plugins as $plugin) {
            if (!$plugin instanceof PluginInterface) {
                continue;
            }

            $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : '';
            $name = $plugin->getName();

            if ($stateRegistry->isPluginDisabled($slug, $plugin) || $stateRegistry->isPluginDisabled($name, $plugin)) {
                if (method_exists($plugin, 'detach')) {
                    $plugin->detach();
                }
                if ($slug !== '') {
                    ViewRegistry::getDefaultInstance()->unregisterPlugin($slug);
                }
            } else {
                $plugin->boot($container);
            }
        }
    }
}
