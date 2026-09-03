<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Core\Container;
use App\Database\Connection;
use App\Database\Migration;
use App\Http\Router;
use App\Plugins\AiModeratorPlugin\AiModeratorPlugin;
use App\Plugins\AiAssistantPlugin\AiAssistantPlugin;
use App\Plugins\AnalyticsDashboardPlugin\AnalyticsDashboardPlugin;
use App\Plugins\AnnouncementPlugin\AnnouncementPlugin;
use App\Plugins\AntiSpamPlugin\AntiSpamPlugin;
use App\Plugins\AttachmentPlugin\AttachmentPlugin;
use App\Plugins\BadgePlugin\BadgePlugin;
use App\Plugins\DirectMessagePlugin\DirectMessagePlugin;
use App\Plugins\DiscordTelegramNotifierPlugin\DiscordTelegramNotifierPlugin;
use App\Plugins\HoneypotAuthPlugin\HoneypotAuthPlugin;
use App\Plugins\MailTesterPlugin\MailTesterPlugin;
use App\Plugins\LiveInteractionsPlugin\LiveInteractionsPlugin;
use App\Plugins\MentionPlugin\MentionPlugin;
use App\Plugins\MyAnimeListPlugin\MyAnimeListPlugin;
use App\Plugins\NewsletterPlugin\NewsletterPlugin;
use App\Plugins\OAuthPlugins\DiscordAuthPlugin;
use App\Plugins\OAuthPlugins\FacebookAuthPlugin;
use App\Plugins\OAuthPlugins\GithubAuthPlugin;
use App\Plugins\OAuthPlugins\GoogleAuthPlugin;
use App\Plugins\PageBuilderPlugin\PageBuilderPlugin;
use App\Plugins\PollPlugin\PollPlugin;
use App\Plugins\ProfileDecorationPlugin\ProfileDecorationPlugin;
use App\Plugins\PwaPlugin\PwaPlugin;
use App\Plugins\RealtimeLiveStreamPlugin\RealtimeLiveStreamPlugin;
use App\Plugins\ReputationContentConcealPlugin\ReputationContentConcealPlugin;
use App\Plugins\ReputationStorePlugin\ReputationStorePlugin;
use App\Plugins\RichEditorPlugin\RichEditorPlugin;
use App\Plugins\SecurityEnhancementsPlugin\SecurityEnhancementsPlugin;
use App\Plugins\SimilarTopicDetectorPlugin\SimilarTopicDetectorPlugin;
use App\Plugins\SiteSeoPlugin\SiteSeoPlugin;
use App\Plugins\SocialMediaPlugin\SocialMediaPlugin;
use App\Plugins\SpaNavigationPlugin\SpaNavigationPlugin;
use App\Plugins\SpotlightPlugin\SpotlightPlugin;
use App\Plugins\ThreadSeoPlugin\ThreadSeoPlugin;
use App\Plugins\TopicDraftPlugin\TopicDraftPlugin;
use App\Plugins\TwoFactorAuthPlugin\TwoFactorAuthPlugin;
use App\Plugins\UserBlockPlugin\UserBlockPlugin;
use App\Plugins\WarningSystemPlugin\WarningSystemPlugin;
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
        $this->container = $container ?? (function_exists('app') ? app() : new Container());
        $this->connection = $connection ?? ($this->container->has(Connection::class) ? $this->container->get(Connection::class) : new Connection());
    }

    public function registerPlugin(PluginInterface $plugin): void
    {
        $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : $plugin->getName();
        $this->loadedPlugins[$slug] = $plugin;
        $plugin->register($this->container);
    }

    public function bootPlugins(): void
    {
        foreach ($this->loadedPlugins as $plugin) {
            if ($plugin instanceof PluginInterface) {
                $this->runPluginMigrations($plugin);
                $plugin->boot($this->container);
            }
        }
    }

    public function getPlugins(): array
    {
        return $this->loadedPlugins;
    }

    public function getPlugin(string $nameOrSlug): ?PluginInterface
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
                    return $plugin;
                }
            }
        }
        return null;
    }

    public function getLoadedPlugins(): array
    {
        return $this->loadedPlugins;
    }

    public function attach(string $nameOrSlug): bool
    {
        $plugin = $this->getPlugin($nameOrSlug);
        if ($plugin !== null) {
            $plugin->boot($this->container);
            return true;
        }
        return false;
    }

    public function attachPlugin(string $nameOrSlug): bool
    {
        return $this->attach($nameOrSlug);
    }

    public function detach(string $nameOrSlug): bool
    {
        $plugin = $this->getPlugin($nameOrSlug);
        if ($plugin !== null) {
            if (method_exists($plugin, 'detach')) {
                $plugin->detach();
            }
            return true;
        }
        return false;
    }

    public function detachPlugin(string $nameOrSlug): bool
    {
        return $this->detach($nameOrSlug);
    }

    public function registerPluginRoutes(Router $router): void
    {
        foreach ($this->loadedPlugins as $plugin) {
            if ($plugin instanceof PluginInterface && method_exists($plugin, 'registerRoutes')) {
                $plugin->registerRoutes($router);
            }
        }
    }

    public function reset(): void
    {
        foreach ($this->loadedPlugins as $plugin) {
            if ($plugin instanceof PluginInterface && method_exists($plugin, 'attach')) {
                $plugin->attach();
            }
        }
        $this->loadPlugins();
        $this->bootPlugins();
    }

    public function toggle(string $nameOrSlug): bool
    {
        $plugin = $this->getPlugin($nameOrSlug);
        if ($plugin !== null) {
            $isAttached = is_callable([$plugin, 'isAttached']) ? (bool)$plugin->isAttached() : false;
            if ($isAttached) {
                if (method_exists($plugin, 'detach')) {
                    $plugin->detach();
                }
                return false;
            } else {
                $plugin->boot($this->container);
                return true;
            }
        }
        return false;
    }

    public function init(): void
    {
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
            $this->registerPlugin(new AiAssistantPlugin());
            $this->registerPlugin(new AnalyticsDashboardPlugin());
            $this->registerPlugin(new SimilarTopicDetectorPlugin());
            $this->registerPlugin(new DiscordTelegramNotifierPlugin());
            $this->registerPlugin(new WebPushPlugin());
            $this->registerPlugin(new RealtimeLiveStreamPlugin());
            $this->registerPlugin(new LiveInteractionsPlugin());
            $this->registerPlugin(new PwaPlugin());
            $this->registerPlugin(new ReputationStorePlugin());
            $this->registerPlugin(new SecurityEnhancementsPlugin());
            $this->registerPlugin(new SpaNavigationPlugin());
            $this->registerPlugin(new RichEditorPlugin());
            $this->registerPlugin(new DirectMessagePlugin());
            $this->registerPlugin(new WarningSystemPlugin());
            $this->registerPlugin(new UserBlockPlugin());
            $this->registerPlugin(new AntiSpamPlugin());
            $this->registerPlugin(new MyAnimeListPlugin());
            $this->registerPlugin(new AttachmentPlugin());
            $this->registerPlugin(new ReputationContentConcealPlugin());
            $this->registerPlugin(new PageBuilderPlugin());
            $this->registerPlugin(new NewsletterPlugin());
            $this->registerPlugin(new GoogleAuthPlugin());
            $this->registerPlugin(new FacebookAuthPlugin());
            $this->registerPlugin(new DiscordAuthPlugin());
            $this->registerPlugin(new GithubAuthPlugin());
            $this->registerPlugin(new ProfileDecorationPlugin());
            $this->registerPlugin(new MentionPlugin());
            $this->registerPlugin(new TopicDraftPlugin());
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
