<?php

declare(strict_types=1);

namespace App\Plugins\Installation;

use App\Core\Container;
use App\Plugins\Lifecycle\PluginLifecycleManager;
use App\Plugins\PluginInterface;

final class PluginInstaller
{
    private Container $container;
    private PluginLifecycleManager $lifecycleManager;

    public function __construct(Container $container, PluginLifecycleManager $lifecycleManager)
    {
        $this->container = $container;
        $this->lifecycleManager = $lifecycleManager;
    }

    public function uninstall(string $nameOrSlug, ?PluginInterface $plugin = null, bool $purgeData = false): bool
    {
        $this->lifecycleManager->disablePlugin($nameOrSlug, $plugin);

        if ($plugin instanceof PluginInterface) {
            if ($purgeData && method_exists($plugin, 'purge')) {
                $plugin->purge($this->container);
            } elseif (method_exists($plugin, 'uninstall')) {
                $plugin->uninstall($this->container);
            }
        }

        return true;
    }
}
