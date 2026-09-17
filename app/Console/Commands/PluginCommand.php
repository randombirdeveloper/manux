<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Plugins\PluginManager;

class PluginCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'plugin:manage';
    }

    public function getDescription(): string
    {
        return __('cli.plugin_manage_desc');
    }

    public function execute(array $args): int
    {
        $manager = new PluginManager();
        $manager->loadPlugins();

        echo __('cli.output_line', ['prefix' => __('cli.prefix_success'), 'message' => __('cli.active_plugins_loaded')]) . PHP_EOL;
        foreach ($manager->getPlugins() as $plugin) {
            $version = method_exists($plugin, 'getVersion') ? (string)$plugin->getVersion() : '1.0.0';
            echo __('cli.plugin_version_line', ['name' => $plugin->getName(), 'version' => $version]) . PHP_EOL;
        }
        return 0;
    }
}
