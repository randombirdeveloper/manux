<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Core\Container;
use App\Database\Connection;
use App\Database\Migration;
use App\Http\Router;
use App\Plugins\AiModeratorPlugin\AiModeratorPlugin;
use App\Plugins\AnnouncementPlugin\AnnouncementPlugin;
use App\Plugins\BadgePlugin\BadgePlugin;
use App\Plugins\DirectMessagePlugin\DirectMessagePlugin;
use App\Plugins\DiscordTelegramNotifierPlugin\DiscordTelegramNotifierPlugin;
use App\Plugins\HoneypotAuthPlugin\HoneypotAuthPlugin;
use App\Plugins\MailTesterPlugin\MailTesterPlugin;
use App\Plugins\PollPlugin\PollPlugin;
use App\Plugins\RealtimeLiveStreamPlugin\RealtimeLiveStreamPlugin;
use App\Plugins\RichEditorPlugin\RichEditorPlugin;
use App\Plugins\SimilarTopicDetectorPlugin\SimilarTopicDetectorPlugin;
use App\Plugins\SiteSeoPlugin\SiteSeoPlugin;
use App\Plugins\SocialMediaPlugin\SocialMediaPlugin;
use App\Plugins\SpaNavigationPlugin\SpaNavigationPlugin;
use App\Plugins\SpotlightPlugin\SpotlightPlugin;
use App\Plugins\ThreadSeoPlugin\ThreadSeoPlugin;
use App\Plugins\TwoFactorAuthPlugin\TwoFactorAuthPlugin;
use App\Plugins\WebhookPlugin\WebhookPlugin;
use App\Plugins\WebPushPlugin\WebPushPlugin;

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
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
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
            if ($plugin instanceof PluginInterface && $this->isAttached($plugin->getName()) && is_callable([$plugin, 'registerRoutes'])) {
                $plugin->registerRoutes($router);
            }
        }
    }

    public function unregisterPlugin(string $nameOrSlug): void
    {
        $normalizedSearch = str_replace(['_', '-'], '', strtolower($nameOrSlug));
        foreach ($this->loadedPlugins as $key => $plugin) {
            if ($plugin instanceof PluginInterface) {
                $name = $plugin->getName();
                $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : '';
                $normalizedSlug = str_replace(['_', '-'], '', strtolower($slug));
                $normalizedName = str_replace(['_', '-'], '', strtolower($name));
                $normalizedKey = str_replace(['_', '-'], '', strtolower((string)$key));

                if ($name === $nameOrSlug || $slug === $nameOrSlug || $key === $nameOrSlug
                    || $normalizedSlug === $normalizedSearch || $normalizedName === $normalizedSearch || $normalizedKey === $normalizedSearch) {
                    if (is_callable([$plugin, 'detach'])) {
                        $plugin->detach();
                    }
                    unset($this->loadedPlugins[$key]);
                    break;
                }
            }
        }
    }

    public function detachPlugin(string $nameOrSlug): void
    {
        $this->unregisterPlugin($nameOrSlug);
    }

    public function getPlugins(): array
    {
        return array_values($this->loadedPlugins);
    }

    public function getLoadedPlugins(): array
    {
        return $this->loadedPlugins;
    }

    public function reset(): void
    {
        $this->loadedPlugins = [];
        $this->loadPlugins();
        $this->bootPlugins();
    }

    public function loadPlugins(): void
    {
        if (empty($this->loadedPlugins)) {
            $this->registerPlugin(new HoneypotAuthPlugin());
            $this->registerPlugin(new SocialMediaPlugin());
            $this->registerPlugin(new TwoFactorAuthPlugin());
            $this->registerPlugin(new ThreadSeoPlugin());
            $this->registerPlugin(new SiteSeoPlugin());
            $this->registerPlugin(new PollPlugin());
            $this->registerPlugin(new WebhookPlugin());
            $this->registerPlugin(new BadgePlugin());
            $this->registerPlugin(new AnnouncementPlugin());
            $this->registerPlugin(new MailTesterPlugin());
            $this->registerPlugin(new SpotlightPlugin());
            $this->registerPlugin(new AiModeratorPlugin());
            $this->registerPlugin(new SimilarTopicDetectorPlugin());
            $this->registerPlugin(new DiscordTelegramNotifierPlugin());
            $this->registerPlugin(new WebPushPlugin());
            $this->registerPlugin(new RealtimeLiveStreamPlugin());
            $this->registerPlugin(new SpaNavigationPlugin());
            $this->registerPlugin(new RichEditorPlugin());
            $this->registerPlugin(new DirectMessagePlugin());
        }
    }

    public function isPluginActive(string $nameOrSlug): bool
    {
        return $this->isAttached($nameOrSlug);
    }

    public function isAttached(string $nameOrSlug): bool
    {
        $normalizedSearch = str_replace(['_', '-'], '', strtolower($nameOrSlug));
        foreach ($this->loadedPlugins as $key => $plugin) {
            if ($plugin instanceof PluginInterface) {
                $name = $plugin->getName();
                $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : '';
                $normalizedSlug = str_replace(['_', '-'], '', strtolower($slug));
                $normalizedName = str_replace(['_', '-'], '', strtolower($name));
                $normalizedKey = str_replace(['_', '-'], '', strtolower((string)$key));

                if ($name === $nameOrSlug || $slug === $nameOrSlug || $key === $nameOrSlug
                    || $normalizedSlug === $normalizedSearch || $normalizedName === $normalizedSearch || $normalizedKey === $normalizedSearch) {
                    if (is_callable([$plugin, 'isAttached'])) {
                        return (bool)$plugin->isAttached();
                    }
                    return true;
                }
            }
        }
        return false;
    }

    public static function isPluginAttached(string $nameOrSlug): bool
    {
        if (function_exists('app') && app()->has(self::class)) {
            return app(self::class)->isAttached($nameOrSlug);
        }

        $staticManager = new self();
        $staticManager->loadPlugins();
        return $staticManager->isAttached($nameOrSlug);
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
