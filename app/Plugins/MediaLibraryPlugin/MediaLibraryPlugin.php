<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\MediaLibraryPlugin\Migrations\CreateMediaLibraryTablesMigration;
use App\Plugins\MediaLibraryPlugin\Migrations\SeedMediaLibraryPermissionsMigration;
use App\Plugins\MediaLibraryPlugin\Migrations\UpgradeMediaListDiscoveryAndLikesTablesMigration;
use App\View\Theme\StyleLoader;

class MediaLibraryPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('media.nav.media');
    }

    public function getSlug(): string
    {
        return 'media-library';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return 'Manux';
    }

    public function getDescription(): string
    {
        return __('media.nav.media');
    }

    public function getSettingsRouteName(): string
    {
        return 'admin.media.providers';
    }

    public function register(Container $container): void
    {
        (new MediaLibraryPluginServiceProvider())->register($container);
    }

    public function attach(?Container $container = null): void
    {
        self::$attached = false;
        $this->boot($container ?? (function_exists('app') ? app() : Container::getInstance()));
    }

    public function boot(Container $container): void
    {
        if (self::$attached) {
            if ($container->has(Router::class)) {
                $this->registerRoutes($container->get(Router::class));
            }
            return;
        }

        self::$attached = true;

        if (class_exists(\App\Security\PermissionRegistry::class)) {
            \App\Security\PermissionRegistry::getInstance()->registerEnum(MediaLibraryPermission::class, 'media_library');
        }

        if (class_exists(\App\View\Components\ComponentRegistry::class)) {
            $component = $container->has(\App\Plugins\MediaLibraryPlugin\Components\MediaListDiscoveryComponent::class)
                ? $container->get(\App\Plugins\MediaLibraryPlugin\Components\MediaListDiscoveryComponent::class)
                : new \App\Plugins\MediaLibraryPlugin\Components\MediaListDiscoveryComponent();
            \App\View\Components\ComponentRegistry::getInstance()->register($component, 'media-library');
            \App\View\Components\ComponentRegistry::getInstance()->registerContract(new \App\View\Components\ComponentContract(
                name: 'media-list-discovery',
                category: 'media',
                icon: 'fa-list-check',
                isSingleton: true,
                supportedPageContexts: ['lists_index', 'home', 'custom', '*'],
                defaultProps: $component->getDefaultProps(),
                editableProps: $component->getEditableProps(),
                ownerPlugin: 'media-library'
            ));
        }

        if (class_exists(\App\Events\Hook::class)) {
            \App\Events\Hook::addFilter('forum.navigation.contents', static function (array $items, array $context): array {
                $locale = (string)($context['locale'] ?? (function_exists('current_locale') ? current_locale() : 'tr'));
                $url = function_exists('route') ? route('media.lists.index', [], $locale) : '/lists';
                $currentPath = (string)($context['current_path'] ?? ($_SERVER['REQUEST_URI'] ?? ''));
                $isActive = str_starts_with($currentPath, '/lists')
                    || str_starts_with($currentPath, '/collections')
                    || str_starts_with($currentPath, '/tier-lists');
                $items[] = [
                    'key' => 'media_lists',
                    'label' => (string)__('media.nav_lists', [], $locale),
                    'url' => $url,
                    'icon' => 'fa-list-check',
                    'is_active' => $isActive,
                ];
                return $items;
            }, 15, 'media-library');
        }

        StyleLoader::getInstance()
            ->register('media_library_css', '/themes/default/assets/css/media-library.css', 'css')
            ->register('tier_editor_css', '/themes/default/assets/css/tier-editor.css', 'css')
            ->register('tier_editor_js', '/themes/default/assets/js/tier-editor.js', 'js', ['type' => 'module'], true)
            ->register('media_library_js', '/themes/default/assets/js/media-library.js', 'js');

        if ($container->has(Router::class)) {
            $router = $container->get(Router::class);
            $this->registerRoutes($router);
        }
    }

    public function registerRoutes(Router $router): void
    {
        if (!self::$attached) {
            return;
        }

        $webRoutes = (new MediaLibraryPluginServiceProvider())->routes();
        foreach ($webRoutes as $def) {
            $methods = $def->getMethods();
            $path = $def->getPath() ?? (($def->getPrefixSlug() ?? '') . ($def->getSlug() ?? ''));
            if ($path === '') {
                continue;
            }
            $callback = $def->getCallback();
            $middlewares = $def->getMiddlewares();

            foreach ($methods as $method) {
                $methodLower = strtolower($method);
                if (method_exists($router, $methodLower) && !$router->hasRoute(strtoupper($method), $path)) {
                    $router->$methodLower($path, $callback, $middlewares);
                }
            }
        }
    }

    public function detach(): void
    {
        self::$attached = false;
        if (class_exists(\App\Security\PermissionRegistry::class)) {
            \App\Security\PermissionRegistry::getInstance()->unregisterOwner('media_library');
        }
        if (class_exists(\App\View\Components\ComponentRegistry::class)) {
            \App\View\Components\ComponentRegistry::getInstance()->unregisterOwner('media-library');
        }
        if (class_exists(\App\View\Components\SlotRegistry::class)) {
            \App\View\Components\SlotRegistry::unregisterOwner('media-library');
        }
        if (class_exists(\App\Events\Hook::class)) {
            \App\Events\Hook::removeHooksByOwner('media-library');
        }
        if (class_exists(Container::class) && Container::getInstance()->has(\App\Cache\HybridCacheManager::class)) {
            Container::getInstance()->get(\App\Cache\HybridCacheManager::class)->flushTags(['media_lists', 'media_discovery']);
        }
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return [
            CreateMediaLibraryTablesMigration::class,
            SeedMediaLibraryPermissionsMigration::class,
            UpgradeMediaListDiscoveryAndLikesTablesMigration::class,
        ];
    }
}
