<?php

declare(strict_types=1);

namespace App\Application\Admin\Plugins;

use App\Plugins\PluginManager;

final class PluginAdminService
{
    public function __construct(
        private readonly PluginManager $pluginManager
    ) {}

    public function getPlugins(): array
    {
        $loaded = $this->pluginManager->getLoadedPlugins();
        $plugins = [];
        foreach ($loaded as $key => $p) {
            $version = (is_object($p) && method_exists($p, 'getVersion')) ? (string)$p->getVersion() : '1.0.0';
            $author = (is_object($p) && method_exists($p, 'getAuthor')) ? (string)$p->getAuthor() : 'Forum Team';
            $name = (is_object($p) && method_exists($p, 'getName')) ? (string)$p->getName() : (string)$p;
            $slug = (is_object($p) && method_exists($p, 'getSlug')) ? (string)$p->getSlug() : (is_string($key) ? $key : $name);
            $status = ($this->pluginManager->isAttached($slug) && $this->pluginManager->isAttached($name)) ? 'active' : 'inactive';
            $settingsRoute = ($p instanceof \App\Plugins\ConfigurablePluginInterface) ? $p->getSettingsRouteName() : null;
            $plugins[] = [
                'id' => $slug,
                'name' => $name,
                'version' => $version,
                'author' => $author,
                'status' => $status,
                'settings_route' => $settingsRoute,
            ];
        }
        return $plugins;
    }

    public function getPlugin(string $nameOrSlug): ?array
    {
        $plugins = $this->getPlugins();
        $normalized = str_replace(['_', '-'], '', strtolower($nameOrSlug));
        foreach ($plugins as $plugin) {
            $normId = str_replace(['_', '-'], '', strtolower($plugin['id']));
            $normName = str_replace(['_', '-'], '', strtolower($plugin['name']));
            if ($plugin['id'] === $nameOrSlug || $plugin['name'] === $nameOrSlug || $normId === $normalized || $normName === $normalized) {
                return $plugin;
            }
        }
        return null;
    }

    public function enablePlugin(string $name): void
    {
        $this->pluginManager->attachPlugin($name);
    }

    public function disablePlugin(string $name): void
    {
        $this->pluginManager->detachPlugin($name);
    }

    public function togglePlugin(string $name): void
    {
        if ($this->pluginManager->isAttached($name)) {
            $this->disablePlugin($name);
        } else {
            $this->enablePlugin($name);
        }
    }

    public function uninstallPlugin(string $name, bool $purgeData = false): void
    {
        $this->pluginManager->uninstallPlugin($name, $purgeData);
    }
}
