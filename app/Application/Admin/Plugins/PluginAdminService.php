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
        foreach ($loaded as $p) {
            $version = (is_object($p) && method_exists($p, 'getVersion')) ? (string)$p->getVersion() : '1.0.0';
            $author = (is_object($p) && method_exists($p, 'getAuthor')) ? (string)$p->getAuthor() : 'Forum Team';
            $name = (is_object($p) && method_exists($p, 'getName')) ? (string)$p->getName() : (string)$p;
            $status = $this->pluginManager->isAttached($name) ? 'active' : 'inactive';
            $plugins[] = [
                'id' => $name,
                'name' => $name,
                'version' => $version,
                'author' => $author,
                'status' => $status,
            ];
        }
        return $plugins;
    }

    public function togglePlugin(string $name): void
    {
        if ($this->pluginManager->isAttached($name)) {
            $this->pluginManager->detachPlugin($name);
        } else {
            $this->pluginManager->loadPlugins();
            $this->pluginManager->bootPlugins();
        }
    }

    public function uninstallPlugin(string $name): void
    {
        $this->pluginManager->detachPlugin($name);
    }
}
