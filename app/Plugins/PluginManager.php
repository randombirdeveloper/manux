<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Core\Container;
use App\Database\Connection;
use App\Database\Migration;
use App\Http\Router;
use App\Plugins\HoneypotAuthPlugin\HoneypotAuthPlugin;
use App\Plugins\SiteSeoPlugin\SiteSeoPlugin;
use App\Plugins\SocialMediaPlugin\SocialMediaPlugin;
use App\Plugins\ThreadSeoPlugin\ThreadSeoPlugin;
use App\Plugins\TwoFactorAuthPlugin\TwoFactorAuthPlugin;

class PluginManager
{
    private Container $container;
    private Connection $connection;

    private array $loadedPlugins = [];
    private array $actions = [];
    private array $filters = [];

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

    public function registerPluginRoutes(Router $router): void
    {
        foreach ($this->loadedPlugins as $plugin) {
            if (is_object($plugin) && method_exists($plugin, 'registerRoutes')) {
                $plugin->registerRoutes($router);
            }
        }
    }

    public function unregisterPlugin(string $name): void
    {
        if (isset($this->loadedPlugins[$name])) {
            $plugin = $this->loadedPlugins[$name];
            if (is_object($plugin) && method_exists($plugin, 'detach')) {
                $plugin->detach();
            }
            unset($this->loadedPlugins[$name]);
        }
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
        if (empty($this->loadedPlugins)) {
            $this->registerPlugin(new HoneypotAuthPlugin());
            $this->registerPlugin(new SocialMediaPlugin());
            $this->registerPlugin(new TwoFactorAuthPlugin());
            $this->registerPlugin(new ThreadSeoPlugin());
            $this->registerPlugin(new SiteSeoPlugin());
            $this->registerPlugin(new \App\Plugins\PollPlugin\PollPlugin());
            $this->registerPlugin(new \App\Plugins\WebhookPlugin\WebhookPlugin());
            $this->registerPlugin(new \App\Plugins\BadgePlugin\BadgePlugin());
            $this->registerPlugin(new \App\Plugins\AnnouncementPlugin\AnnouncementPlugin());
        }
    }

    public function isPluginActive(string $name): bool
    {
        return isset($this->loadedPlugins[$name]);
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

    public function addAction(string $tag, callable $callback, int $priority = 10): void
    {
        $this->actions[$tag][$priority][] = $callback;
    }

    public function doAction(string $tag, mixed ...$args): void
    {
        if (!isset($this->actions[$tag])) {
            return;
        }

        ksort($this->actions[$tag]);
        foreach ($this->actions[$tag] as $callbacks) {
            foreach ($callbacks as $callback) {
                call_user_func_array($callback, $args);
            }
        }
    }

    public function addFilter(string $tag, callable $callback, int $priority = 10): void
    {
        $this->filters[$tag][$priority][] = $callback;
    }

    public function applyFilters(string $tag, mixed $value, mixed ...$args): mixed
    {
        if (!isset($this->filters[$tag])) {
            return $value;
        }

        ksort($this->filters[$tag]);
        foreach ($this->filters[$tag] as $callbacks) {
            foreach ($callbacks as $callback) {
                $value = call_user_func_array($callback, array_merge([$value], $args));
            }
        }

        return $value;
    }
}
