<?php

declare(strict_types=1);

namespace App\Plugins\Lifecycle;

use App\Plugins\PluginInterface;
use App\Plugins\PluginStateRegistry;

final class PluginLifecycleManager
{
    private PluginStateRegistry $stateRegistry;

    public function __construct(PluginStateRegistry $stateRegistry)
    {
        $this->stateRegistry = $stateRegistry;
    }

    public function isPluginDisabled(string $nameOrSlug, ?PluginInterface $plugin = null): bool
    {
        return $this->stateRegistry->isPluginDisabled($nameOrSlug, $plugin);
    }

    public function disablePlugin(string $nameOrSlug, ?PluginInterface $plugin = null): bool
    {
        $result = $this->stateRegistry->disablePlugin($nameOrSlug, $plugin);
        if ($plugin !== null && method_exists($plugin, 'detach')) {
            $plugin->detach();
        }
        return $result;
    }

    public function enablePlugin(string $nameOrSlug, ?PluginInterface $plugin = null): bool
    {
        $result = $this->stateRegistry->enablePlugin($nameOrSlug, $plugin);
        if ($plugin !== null && method_exists($plugin, 'attach')) {
            $plugin->attach();
        }
        return $result;
    }

    public function toggle(string $nameOrSlug, ?PluginInterface $plugin = null): bool
    {
        if ($this->isAttached($nameOrSlug, $plugin)) {
            $this->disablePlugin($nameOrSlug, $plugin);
            return false;
        }

        $this->enablePlugin($nameOrSlug, $plugin);
        return true;
    }

    public function isAttached(string $nameOrSlug, ?PluginInterface $plugin = null): bool
    {
        if ($this->isPluginDisabled($nameOrSlug, $plugin)) {
            return false;
        }

        if ($plugin === null) {
            return false;
        }

        $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : '';
        $name = $plugin->getName();

        if ($this->isPluginDisabled($slug, $plugin) || $this->isPluginDisabled($name, $plugin)) {
            return false;
        }

        if (is_callable([$plugin, 'isAttached'])) {
            return (bool)$plugin->isAttached();
        }

        return true;
    }
}
