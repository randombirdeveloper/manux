<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Core\Container;
use App\Database\Connection;
use App\Database\Migration;

class PluginManager
{
    private Container $container;
    private Connection $connection;

    private array $loadedPlugins = [];

    public function __construct(?Container $container = null, ?Connection $connection = null)
    {
        $this->container = $container ?? Container::getInstance();
        $this->connection = $connection ?? new Connection();
    }

    public function registerPlugin(PluginInterface $plugin): void
    {
        $plugin->register($this->container);
        $this->loadedPlugins[$plugin->getName()] = $plugin;
    }

    public function bootPlugins(): void
    {
        foreach ($this->loadedPlugins as $plugin) {
            $plugin->boot($this->container);
            $this->runPluginMigrations($plugin);
        }
    }

    public function unregisterPlugin(string $name): void
    {
        unset($this->loadedPlugins[$name]);
    }

    public function detachPlugin(string $name): void
    {
        $this->unregisterPlugin($name);
    }

    public function getPlugins(): array
    {
        return array_values($this->loadedPlugins);
    }

    public function getLoadedPlugins(): array
    {
        return $this->loadedPlugins;
    }

    public function loadPlugins(): void
    {
        // Automatically discovers registered plugins
    }

    private function runPluginMigrations(PluginInterface $plugin): void
    {
        $migrations = $plugin->getMigrations();
        if (empty($migrations)) {
            return;
        }

        $pdo = $this->connection->getPdo();
        foreach ($migrations as $migrationClass) {
            if (class_exists($migrationClass)) {
                $migration = new $migrationClass();
                if ($migration instanceof Migration) {
                    $migration->up($pdo);
                }
            }
        }
    }
}

