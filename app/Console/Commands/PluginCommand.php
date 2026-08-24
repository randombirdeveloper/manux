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

        echo "[ SUCCESS ] " . __('cli.active_plugins_loaded') . "\n";
        foreach ($manager->getPlugins() as $plugin) {
            echo " - " . $plugin->getName() . " (v" . $plugin->getVersion() . ")\n";
        }
        return 0;
    }
}
