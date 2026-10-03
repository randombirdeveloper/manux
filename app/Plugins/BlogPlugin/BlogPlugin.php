<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin;

use App\Application\Admin\Roles\PermissionCatalogService;
use App\Cache\HybridCacheManager;
use App\Core\Container;
use App\Http\Router;
use App\Plugins\BlogPlugin\Components\BlogCategoriesComponent;
use App\Plugins\BlogPlugin\Components\BlogPopularPostsComponent;
use App\Plugins\BlogPlugin\Components\BlogSearchComponent;
use App\Plugins\BlogPlugin\Components\BlogSliderComponent;
use App\Plugins\BlogPlugin\Components\BlogTagsComponent;
use App\Plugins\BlogPlugin\Components\BlogUserDropdownComponent;
use App\Plugins\BlogPlugin\Migrations\AddAiGeneratedColumnToBlogRevisionsMigration;
use App\Plugins\BlogPlugin\Migrations\AddIsAnonymousColumnToBlogCommentsMigration;
use App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration;
use App\Plugins\ConfigurablePluginInterface;
use App\Plugins\PluginInterface;
use App\View\Components\ComponentRegistry;
use App\View\SlotRegistry;

class BlogPlugin implements PluginInterface, ConfigurablePluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.blog.name');
    }

    public function getSlug(): string
    {
        return 'blog';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.blog.author');
    }

    public function getDescription(): string
    {
        return __('plugins.blog.description');
    }

    public function getSettingsRouteName(): string
    {
        return 'admin.blog.settings';
    }

    public function register(Container $container): void
    {
        (new BlogPluginServiceProvider())->register($container);
    }

    public function attach(?Container $container = null): void
    {
        self::$attached = false;
        $this->boot($container ?? Container::getInstance());
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        PermissionCatalogService::registerGroup('blog', [
            'title' => function_exists('__') ? __('permissions.groups.blog') : 'Blog Management',
            'permissions' => [
                'blog.view' => function_exists('__') ? __('permissions.blog.view') : 'View Blog Posts',
                'blog.create' => function_exists('__') ? __('permissions.blog.create') : 'Create Blog Posts',
                'blog.edit' => function_exists('__') ? __('permissions.blog.edit') : 'Edit Own Blog Posts',
                'blog.edit_any' => function_exists('__') ? __('permissions.blog.edit_any') : 'Edit Any Blog Post',
                'blog.publish' => function_exists('__') ? __('permissions.blog.publish') : 'Publish and Review Blog Posts',
                'blog.delete' => function_exists('__') ? __('permissions.blog.delete') : 'Delete Own Blog Posts',
                'blog.delete_any' => function_exists('__') ? __('permissions.blog.delete_any') : 'Delete Any Blog Post',
                'blog.comment' => function_exists('__') ? __('permissions.blog.comment') : 'Post Comments on Blog',
                'blog.moderate_comments' => function_exists('__') ? __('permissions.blog.moderate_comments') : 'Moderate Blog Comments',
                'blog.manage_categories' => function_exists('__') ? __('permissions.blog.manage_categories') : 'Manage Blog Categories',
                'blog.manage_tags' => function_exists('__') ? __('permissions.blog.manage_tags') : 'Manage Blog Tags',
                'blog.manage_settings' => function_exists('__') ? __('permissions.blog.manage_settings') : 'Manage Blog Settings',
            ],
        ], 'blog');

        $sliderComponent = $container->has(BlogSliderComponent::class)
            ? $container->get(BlogSliderComponent::class)
            : new BlogSliderComponent();

        $searchComponent = $container->has(BlogSearchComponent::class)
            ? $container->get(BlogSearchComponent::class)
            : new BlogSearchComponent();

        $categoriesComponent = $container->has(BlogCategoriesComponent::class)
            ? $container->get(BlogCategoriesComponent::class)
            : new BlogCategoriesComponent();

        $tagsComponent = $container->has(BlogTagsComponent::class)
            ? $container->get(BlogTagsComponent::class)
            : new BlogTagsComponent();

        $popularComponent = $container->has(BlogPopularPostsComponent::class)
            ? $container->get(BlogPopularPostsComponent::class)
            : new BlogPopularPostsComponent();

        ComponentRegistry::getInstance()->register($sliderComponent, 'blog');
        ComponentRegistry::getInstance()->register($searchComponent, 'blog');
        ComponentRegistry::getInstance()->register($categoriesComponent, 'blog');
        ComponentRegistry::getInstance()->register($tagsComponent, 'blog');
        ComponentRegistry::getInstance()->register($popularComponent, 'blog');

        SlotRegistry::register(
            'layout.home.lead',
            BlogSliderComponent::class,
            5,
            ['is_lead_slot' => true],
            'blog'
        );

        SlotRegistry::register(
            'header.user_dropdown_items',
            BlogUserDropdownComponent::class,
            20,
            [],
            'blog'
        );

        \App\Events\Hook::addFilter('forum.navigation.contents', static function (array $items, array $context): array {
            $locale = (string)($context['locale'] ?? 'tr');
            $url = route('blog.index', [], $locale);
            $items[] = [
                'key' => 'blog',
                'label' => (string)__('theme.sidebar_nav.blog', [], $locale),
                'url' => $url,
                'icon' => 'fa-newspaper',
            ];
            return $items;
        }, 10, 'blog');

        \App\Events\Hook::addFilter('forum.navigation.personal', static function (array $items, array $context): array {
            $userId = (int)($context['user_id'] ?? 0);
            if ($userId <= 0) {
                return $items;
            }
            $locale = (string)($context['locale'] ?? 'tr');
            $userRoleId = (int)($_SESSION['role_id'] ?? ($_SESSION['user']['role_id'] ?? 0));
            $isAdmin = !empty($_SESSION['is_admin'])
                || !empty($_SESSION['user']['is_admin'])
                || (($_SESSION['role'] ?? ($_SESSION['user']['role'] ?? '')) === 'admin')
                || ($userRoleId === 1);

            $rbac = function_exists('app') && app()->has(\App\Auth\RbacEngine::class) ? app(\App\Auth\RbacEngine::class) : null;
            $canCreate = $isAdmin || ($rbac !== null && $userRoleId > 0 && $rbac->roleHasPermission($userRoleId, 'blog.posts.create'));
            $canEditOwn = $isAdmin || ($rbac !== null && $userRoleId > 0 && $rbac->roleHasPermission($userRoleId, 'blog.posts.edit_own'));

            if ($canCreate || $canEditOwn) {
                $myPostsUrl = function_exists('route') ? route('blog.author.my_posts', [], $locale) : '/blog/author/my-posts';
                $items[] = [
                    'key' => 'blog_my_posts',
                    'label' => (string)__('theme.sidebar_nav.my_articles', [], $locale),
                    'url' => $myPostsUrl,
                    'icon' => 'fa-file-lines',
                ];
            }
            if ($canCreate) {
                $createBlogUrl = function_exists('route') ? route('blog.author.create', [], $locale) : '/blog/author/create';
                $items[] = [
                    'key' => 'blog_create',
                    'label' => (string)__('theme.sidebar_nav.write_blog', [], $locale),
                    'url' => $createBlogUrl,
                    'icon' => 'fa-pen-nib',
                ];
            }
            return $items;
        }, 10, 'blog');

        if ($container->has(Router::class)) {
            $router = $container->get(Router::class);
            $this->registerRoutes($router);
        }

        BlogHomeLayoutMigrator::migrateIfNeeded($container);
    }

    public function registerRoutes(Router $router): void
    {
        if (!self::$attached) {
            return;
        }

        $webRoutes = (new BlogPluginServiceProvider())->routes();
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
                if (method_exists($router, $methodLower)) {
                    $router->$methodLower($path, $callback, $middlewares);
                }
            }
        }
    }

    public function detach(): void
    {
        self::$attached = false;
        SlotRegistry::unregisterOwner('blog');
        \App\Events\Hook::removeHooksByOwner('blog');
        ComponentRegistry::getInstance()->unregisterOwner('blog');
        PermissionCatalogService::unregisterOwner('blog');

        if (function_exists('app') && app()->has(HybridCacheManager::class)) {
            app(HybridCacheManager::class)->flushTags(['blog_popular', 'blog']);
        }
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return [
            CreateBlogTablesMigration::class,
            AddAiGeneratedColumnToBlogRevisionsMigration::class,
            AddIsAnonymousColumnToBlogCommentsMigration::class,
        ];
    }
}
