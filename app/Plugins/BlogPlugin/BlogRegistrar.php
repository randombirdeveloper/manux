<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin;

use App\Application\Admin\Roles\PermissionCatalogService;
use App\Auth\RbacEngine;
use App\Cache\HybridCacheManager;
use App\Core\Container;
use App\Domain\Enums\SystemCapability;
use App\Events\Hook;
use App\Modules\Discovery\Application\Service\FeedSourceRegistry;
use App\Plugins\BlogPlugin\Components\BlogCategoriesComponent;
use App\Plugins\BlogPlugin\Components\BlogPopularPostsComponent;
use App\Plugins\BlogPlugin\Components\BlogSearchComponent;
use App\Plugins\BlogPlugin\Components\BlogSliderComponent;
use App\Plugins\BlogPlugin\Components\BlogTagsComponent;
use App\Plugins\BlogPlugin\Components\BlogUserDropdownComponent;
use App\Plugins\BlogPlugin\Infrastructure\Persistence\BlogFeedSourceAdapter;
use App\Security\PermissionRegistry;
use App\View\Components\ComponentRegistry;
use App\View\SlotRegistry;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\ServiceBinderInterface;
use Psr\Container\ContainerInterface;

final class BlogRegistrar
{
    private static bool $attached = false;

    public static function registerServices(mixed $container): void
    {
        if ($container instanceof RegistrationContext) {
            BlogServiceBinder::bind($container);
        } elseif (function_exists('app') && app() instanceof RegistrationContext) {
            BlogServiceBinder::bind(app());
        }
    }

    public static function bootServices(mixed $container = null): void
    {
        if (self::$attached) {
            return;
        }

        self::$attached = true;

        $resolved = $container instanceof ContainerInterface
            ? $container
            : (function_exists('app') ? app() : Container::getInstance());

        if (class_exists(PermissionRegistry::class)) {
            PermissionRegistry::getInstance()->registerEnum(BlogPermission::class, 'blog');
        }

        PermissionCatalogService::registerGroup('blog', [
            'title' => (string)__('permissions.groups.blog'),
            'permissions' => [
                'blog.view' => (string)__('permissions.blog.view'),
                'blog.create' => (string)__('permissions.blog.create'),
                'blog.edit' => (string)__('permissions.blog.edit'),
                'blog.edit_any' => (string)__('permissions.blog.edit_any'),
                'blog.publish' => (string)__('permissions.blog.publish'),
                'blog.delete' => (string)__('permissions.blog.delete'),
                'blog.delete_any' => (string)__('permissions.blog.delete_any'),
                'blog.comment' => (string)__('permissions.blog.comment'),
                'blog.moderate_comments' => (string)__('permissions.blog.moderate_comments'),
                'blog.manage_categories' => (string)__('permissions.blog.manage_categories'),
                'blog.manage_tags' => (string)__('permissions.blog.manage_tags'),
                'blog.manage_settings' => (string)__('permissions.blog.manage_settings'),
            ],
        ], 'blog');

        $sliderComponent = ($resolved instanceof ContainerInterface && $resolved->has(BlogSliderComponent::class))
            ? $resolved->get(BlogSliderComponent::class)
            : new BlogSliderComponent();

        $searchComponent = ($resolved instanceof ContainerInterface && $resolved->has(BlogSearchComponent::class))
            ? $resolved->get(BlogSearchComponent::class)
            : new BlogSearchComponent();

        $categoriesComponent = ($resolved instanceof ContainerInterface && $resolved->has(BlogCategoriesComponent::class))
            ? $resolved->get(BlogCategoriesComponent::class)
            : new BlogCategoriesComponent();

        $tagsComponent = ($resolved instanceof ContainerInterface && $resolved->has(BlogTagsComponent::class))
            ? $resolved->get(BlogTagsComponent::class)
            : new BlogTagsComponent();

        $popularComponent = ($resolved instanceof ContainerInterface && $resolved->has(BlogPopularPostsComponent::class))
            ? $resolved->get(BlogPopularPostsComponent::class)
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

        Hook::addFilter('forum.navigation.contents', static function (array $items, array $context): array {
            $locale = (string)($context['locale'] ?? 'tr');
            $url = function_exists('route') ? route('blog.index', [], $locale) : '/blog';
            $items[] = [
                'key' => 'blog',
                'label' => (string)__('theme.sidebar_nav.blog', [], $locale),
                'url' => $url,
                'icon' => 'fa-newspaper',
            ];
            return $items;
        }, 10, 'blog');

        Hook::addFilter('forum.navigation.personal', static function (array $items, array $context): array {
            $userId = (int)($context['user_id'] ?? 0);
            if ($userId <= 0) {
                return $items;
            }
            $locale = (string)($context['locale'] ?? 'tr');
            $userRoleId = (int)($_SESSION['role_id'] ?? ($_SESSION['user']['role_id'] ?? 0));
            $isAdmin = function_exists('current_user_has_capability') && (
                current_user_has_capability(SystemCapability::ADMIN_ACCESS, $userId)
                || current_user_has_capability(SystemCapability::ROOT, $userId)
            );

            $rbac = function_exists('app') && app()->has(RbacEngine::class) ? app(RbacEngine::class) : null;
            $canCreate = $isAdmin || ($rbac !== null && $userRoleId > 0 && $rbac->roleHasPermission($userRoleId, BlogPermission::CREATE));
            $canEditOwn = $isAdmin || ($rbac !== null && $userRoleId > 0 && $rbac->roleHasPermission($userRoleId, BlogPermission::EDIT));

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

        if ($resolved instanceof ContainerInterface && $resolved->has(FeedSourceRegistry::class)
            && $resolved->has(BlogFeedSourceAdapter::class)) {
            $registry = $resolved->get(FeedSourceRegistry::class);
            $registry->register($resolved->get(BlogFeedSourceAdapter::class));
        }

        $containerForMigrator = $resolved instanceof Container ? $resolved : Container::getInstance();
        BlogHomeLayoutMigrator::migrateIfNeeded($containerForMigrator);
    }

    public static function detachServices(): void
    {
        self::$attached = false;
        SlotRegistry::unregisterOwner('blog');
        Hook::removeHooksByOwner('blog');
        ComponentRegistry::getInstance()->unregisterOwner('blog');
        PermissionCatalogService::unregisterOwner('blog');
        if (class_exists(PermissionRegistry::class)) {
            PermissionRegistry::getInstance()->unregisterOwner('blog');
        }

        if (function_exists('app') && app()->has(HybridCacheManager::class)) {
            app(HybridCacheManager::class)->flushTags(['blog_popular', 'blog']);
        }
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }
}
