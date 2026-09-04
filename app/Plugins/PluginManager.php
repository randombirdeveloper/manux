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
use App\Plugins\ForumOverviewPlugin\ForumOverviewPlugin;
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
    private static ?self $staticInstance = null;
    private Container $container;
    private Connection $connection;

    private array $loadedPlugins = [];
    private array $actions = [];
    private array $filters = [];
    private array $disabledPlugins = [];
    private bool $disabledPluginsLoaded = false;

    public static function getStaticInstance(): ?self
    {
        return self::$staticInstance;
    }

    public static function setStaticInstance(?self $instance): void
    {
        self::$staticInstance = $instance;
    }

    public function __construct(?Container $container = null, ?Connection $connection = null)
    {
        $this->container = $container ?? (function_exists('app') ? app() : new Container());
        $this->connection = $connection ?? ($this->container->has(Connection::class) ? $this->container->get(Connection::class) : new Connection());
        self::$staticInstance = $this;
    }

    private function normalizePluginIdentifier(string $identifier): string
    {
        return str_replace(['_', '-'], '', strtolower(trim($identifier)));
    }

    public function loadDisabledPlugins(): array
    {
        if ($this->disabledPluginsLoaded) {
            return $this->disabledPlugins;
        }

        try {
            $settings = $this->container->has(\App\Settings\SettingsSchemaManager::class)
                ? $this->container->get(\App\Settings\SettingsSchemaManager::class)
                : new \App\Settings\SettingsSchemaManager();
            $raw = $settings->getSetting('disabled_plugins', '[]');
            $decoded = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
            if (is_array($decoded)) {
                $this->disabledPlugins = array_values(array_unique(array_filter($decoded, 'is_string')));
                $this->disabledPluginsLoaded = true;
                return $this->disabledPlugins;
            }
        } catch (\Throwable) {
            $this->disabledPluginsLoaded = true;
            return $this->disabledPlugins;
        }

        $this->disabledPluginsLoaded = true;
        return $this->disabledPlugins;
    }

    public function saveDisabledPlugins(array $disabled): void
    {
        $this->disabledPlugins = array_values(array_unique(array_filter($disabled, 'is_string')));
        $this->disabledPluginsLoaded = true;
        $json = json_encode($this->disabledPlugins);

        try {
            $settings = $this->container->has(\App\Settings\SettingsSchemaManager::class)
                ? $this->container->get(\App\Settings\SettingsSchemaManager::class)
                : new \App\Settings\SettingsSchemaManager();
            $settings->updateSetting('disabled_plugins', $json);
        } catch (\Throwable) {
            $this->disabledPluginsLoaded = true;
        }
    }

    public function getDisabledPlugins(): array
    {
        return $this->loadDisabledPlugins();
    }

    public function isPluginDisabled(string $nameOrSlug): bool
    {
        $this->loadDisabledPlugins();
        if (empty($this->disabledPlugins)) {
            return false;
        }

        $searchNormalized = $this->normalizePluginIdentifier($nameOrSlug);
        foreach ($this->disabledPlugins as $item) {
            if ($item === $nameOrSlug || $this->normalizePluginIdentifier($item) === $searchNormalized) {
                return true;
            }
        }

        $plugin = $this->getPlugin($nameOrSlug);
        if ($plugin !== null) {
            $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : '';
            $name = $plugin->getName();
            $normSlug = $this->normalizePluginIdentifier($slug);
            $normName = $this->normalizePluginIdentifier($name);
            foreach ($this->disabledPlugins as $item) {
                $normItem = $this->normalizePluginIdentifier($item);
                if ($item === $slug || $item === $name || $normItem === $normSlug || $normItem === $normName) {
                    return true;
                }
            }
        }

        return false;
    }

    public function disablePlugin(string $nameOrSlug): bool
    {
        $plugin = $this->getPlugin($nameOrSlug);
        $slug = ($plugin !== null && method_exists($plugin, 'getSlug')) ? (string)$plugin->getSlug() : $nameOrSlug;

        $this->loadDisabledPlugins();
        if (!$this->isPluginDisabled($slug)) {
            $this->disabledPlugins[] = $slug;
            $this->saveDisabledPlugins($this->disabledPlugins);
        }

        if ($plugin !== null) {
            \App\Core\View\ViewRegistry::getDefaultInstance()->unregisterPlugin($slug);
            \App\Core\View\ViewRegistry::getDefaultInstance()->unregisterPlugin($nameOrSlug);
            if (method_exists($plugin, 'detach')) {
                $plugin->detach();
            }
        }

        return true;
    }

    public function enablePlugin(string $nameOrSlug): bool
    {
        $this->loadDisabledPlugins();
        $searchNorm = $this->normalizePluginIdentifier($nameOrSlug);
        $plugin = $this->getPlugin($nameOrSlug);
        $slug = ($plugin !== null && method_exists($plugin, 'getSlug')) ? (string)$plugin->getSlug() : $nameOrSlug;
        $name = $plugin !== null ? $plugin->getName() : '';
        $slugNorm = $this->normalizePluginIdentifier($slug);
        $nameNorm = $this->normalizePluginIdentifier($name);

        $this->disabledPlugins = array_values(array_filter($this->disabledPlugins, function($item) use ($nameOrSlug, $searchNorm, $slug, $slugNorm, $name, $nameNorm) {
            $normItem = $this->normalizePluginIdentifier($item);
            return $item !== $nameOrSlug && $normItem !== $searchNorm && $item !== $slug && $normItem !== $slugNorm && $item !== $name && $normItem !== $nameNorm;
        }));
        $this->saveDisabledPlugins($this->disabledPlugins);

        if ($plugin !== null) {
            $plugin->boot($this->container);
            \App\Core\View\ViewRegistry::getDefaultInstance()->reset();
        }

        return true;
    }

    public function registerPlugin(PluginInterface $plugin): void
    {
        $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : $plugin->getName();
        $this->loadedPlugins[$slug] = $plugin;
        $plugin->register($this->container);
    }

    public function bootPlugins(): void
    {
        $this->loadDisabledPlugins();
        foreach ($this->loadedPlugins as $plugin) {
            if ($plugin instanceof PluginInterface) {
                $this->runPluginMigrations($plugin);
                $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : '';
                $name = $plugin->getName();
                if ($this->isPluginDisabled($slug) || $this->isPluginDisabled($name)) {
                    if (method_exists($plugin, 'detach')) {
                        $plugin->detach();
                    }
                    if ($slug !== '') {
                        \App\Core\View\ViewRegistry::getDefaultInstance()->unregisterPlugin($slug);
                    }
                } else {
                    $plugin->boot($this->container);
                }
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
        return $this->enablePlugin($nameOrSlug);
    }

    public function attachPlugin(string $nameOrSlug): bool
    {
        return $this->attach($nameOrSlug);
    }

    public function detach(string $nameOrSlug): bool
    {
        return $this->disablePlugin($nameOrSlug);
    }

    public function detachPlugin(string $nameOrSlug): bool
    {
        return $this->detach($nameOrSlug);
    }

    public function registerPluginRoutes(Router $router): void
    {
        foreach ($this->loadedPlugins as $plugin) {
            if ($plugin instanceof PluginInterface && method_exists($plugin, 'registerRoutes')) {
                $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : '';
                $name = $plugin->getName();
                if ($this->isPluginDisabled($slug) || $this->isPluginDisabled($name)) {
                    continue;
                }
                $plugin->registerRoutes($router);
            }
        }
    }

    public function reset(): void
    {
        $this->disabledPlugins = [];
        $this->disabledPluginsLoaded = true;
        $this->saveDisabledPlugins([]);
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
        if ($this->isAttached($nameOrSlug)) {
            $this->disablePlugin($nameOrSlug);
            return false;
        } else {
            $this->enablePlugin($nameOrSlug);
            return true;
        }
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
            $this->registerPlugin(new ForumOverviewPlugin());
        }
    }

    public function isPluginActive(string $nameOrSlug): bool
    {
        return $this->isAttached($nameOrSlug);
    }

    public function isAttached(string $nameOrSlug): bool
    {
        if ($this->isPluginDisabled($nameOrSlug)) {
            return false;
        }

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
                    if ($this->isPluginDisabled($slug) || $this->isPluginDisabled($name)) {
                        return false;
                    }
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
            $manager = app(self::class);
            return $manager->isAttached($nameOrSlug);
        }

        if (self::$staticInstance !== null) {
            return self::$staticInstance->isAttached($nameOrSlug);
        }

        return false;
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
