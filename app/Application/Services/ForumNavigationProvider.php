<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Domain\Entities\Category;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;

class ForumNavigationProvider
{
    private ?CategoryRepositoryInterface $categoryRepo;
    private static array $customContributions = [];
    private array $menuDataCache = [];

    public function __construct(?CategoryRepositoryInterface $categoryRepo = null)
    {
        $this->categoryRepo = $categoryRepo ?? (
            function_exists('app') && app()->has(CategoryRepositoryInterface::class)
                ? app(CategoryRepositoryInterface::class)
                : null
        );
    }

    public static function registerContribution(string $groupKey, array $item, ?string $owner = null): void
    {
        if ($owner !== null) {
            $item['owner'] = $owner;
        }
        self::$customContributions[$groupKey][] = $item;
    }

    public static function unregisterOwner(string $owner): void
    {
        foreach (self::$customContributions as $groupKey => $items) {
            self::$customContributions[$groupKey] = array_values(array_filter(
                $items,
                static fn(array $item): bool => ($item['owner'] ?? null) !== $owner
            ));
            if (empty(self::$customContributions[$groupKey])) {
                unset(self::$customContributions[$groupKey]);
            }
        }
    }

    public static function clearContributions(): void
    {
        self::$customContributions = [];
    }

    private function safeRoute(string $name, array $params = [], ?string $locale = null, string $fallback = ''): string
    {
        $catalog = class_exists(\App\Core\Routing\RouteCatalog::class)
            ? \App\Core\Routing\RouteCatalog::getDefaultInstance()
            : null;

        if ($catalog !== null && $catalog->has($name) && function_exists('route')) {
            return route($name, $params, $locale);
        }

        if ($fallback !== '') {
            return $fallback;
        }

        if (class_exists(\App\Core\Routing\RouteCatalog::class)) {
            $catalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
            $def = $catalog->get($name);
            if ($def !== null) {
                $paths = $catalog->getPathResolver()->resolveRegistrationPaths($def);
                if (!empty($paths)) {
                    return function_exists('site_url') ? site_url(reset($paths)) : reset($paths);
                }
            }
        }

        return '';
    }

    private function userHasPermission(?int $userId, string $permission): bool
    {
        if ($userId === null || $userId <= 0) {
            return false;
        }

        $isAdmin = !empty($_SESSION['is_admin'])
            || !empty($_SESSION['user']['is_admin'])
            || (($_SESSION['role'] ?? ($_SESSION['user']['role'] ?? '')) === 'admin')
            || (($_SESSION['role_id'] ?? ($_SESSION['user']['role_id'] ?? 0)) === 1);

        if ($isAdmin) {
            return true;
        }

        if (function_exists('app') && app()->has(\App\Auth\RbacEngine::class)) {
            $rbac = app(\App\Auth\RbacEngine::class);
            $roleId = (int)($_SESSION['role_id'] ?? ($_SESSION['user']['role_id'] ?? 0));
            if ($roleId > 0) {
                return $rbac->roleHasPermission($roleId, $permission);
            }
        }

        return false;
    }

    public function getMenuData(?int $userId = null, string $tenantId = 'default', string $locale = 'tr'): array
    {
        $cacheKey = ($userId ?? 0) . ':' . $tenantId . ':' . $locale;
        if (isset($this->menuDataCache[$cacheKey])) {
            return $this->menuDataCache[$cacheKey];
        }

        $homeUrl = $this->safeRoute('forum.index', [], $locale);
        $categoriesUrl = $this->safeRoute('categories.index', [], $locale);
        $threadsBaseUrl = $this->safeRoute('threads.index', [], $locale);
        $recentSeparator = str_contains($threadsBaseUrl, '?') ? '&' : '?';
        $popularSeparator = str_contains($threadsBaseUrl, '?') ? '&' : '?';
        $recentUrl = $threadsBaseUrl . $recentSeparator . 'sort=recent';
        $popularUrl = $threadsBaseUrl . $popularSeparator . 'sort=popular';
        $createUrl = $this->safeRoute('threads.create', [], $locale);

        $exploreLinks = [
            [
                'key' => 'home',
                'label' => (string)__('theme.sidebar_nav.home', [], $locale),
                'url' => $homeUrl,
                'icon' => 'fa-house',
            ],
            [
                'key' => 'categories',
                'label' => (string)__('theme.sidebar_nav.all_categories', [], $locale),
                'url' => $categoriesUrl,
                'icon' => 'fa-folder-tree',
            ],
            [
                'key' => 'recent',
                'label' => (string)__('theme.sidebar_nav.recent', [], $locale),
                'url' => $recentUrl,
                'icon' => 'fa-clock',
                'is_default' => true,
            ],
            [
                'key' => 'popular',
                'label' => (string)__('theme.sidebar_nav.popular', [], $locale),
                'url' => $popularUrl,
                'icon' => 'fa-fire',
            ],
        ];

        if (!empty(self::$customContributions['explore'])) {
            foreach (self::$customContributions['explore'] as $item) {
                $exploreLinks[] = $item;
            }
        }

        $exploreLinks = (array)\App\Events\Hook::applyFilters('forum.navigation.explore', $exploreLinks, [
            'locale' => $locale,
            'user_id' => $userId,
            'tenant_id' => $tenantId,
        ]);

        $contentLinks = [];
        if (!empty(self::$customContributions['contents'])) {
            foreach (self::$customContributions['contents'] as $item) {
                $contentLinks[] = $item;
            }
        }

        $contentLinks = (array)\App\Events\Hook::applyFilters('forum.navigation.contents', $contentLinks, [
            'locale' => $locale,
            'user_id' => $userId,
            'tenant_id' => $tenantId,
        ]);

        $personalLinks = [];
        if ($userId !== null && $userId > 0) {
            $username = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? ''));
            $profileUrl = $this->safeRoute('user.profile', ['username' => $username, 'id' => (string)$userId], $locale);
            $bookmarksUrl = $this->safeRoute('bookmarks.index', [], $locale);
            $subscriptionsUrl = $this->safeRoute('subscriptions.index', [], $locale);
            $settingsUrl = $this->safeRoute('user.settings.index', [], $locale);

            $personalLinks[] = [
                'key' => 'bookmarks',
                'label' => (string)__('theme.sidebar_nav.bookmarks', [], $locale),
                'url' => $bookmarksUrl,
                'icon' => 'fa-bookmark',
            ];
            $personalLinks[] = [
                'key' => 'subscriptions',
                'label' => (string)__('theme.sidebar_nav.subscriptions', [], $locale),
                'url' => $subscriptionsUrl,
                'icon' => 'fa-bell',
            ];
            $personalLinks[] = [
                'key' => 'profile',
                'label' => (string)__('theme.sidebar_nav.profile', [], $locale),
                'url' => $profileUrl,
                'icon' => 'fa-user',
            ];
            $personalLinks[] = [
                'key' => 'settings',
                'label' => (string)__('theme.sidebar_nav.settings', [], $locale),
                'url' => $settingsUrl,
                'icon' => 'fa-gear',
            ];

            if (!empty(self::$customContributions['personal'])) {
                foreach (self::$customContributions['personal'] as $item) {
                    $personalLinks[] = $item;
                }
            }

            $personalLinks = (array)\App\Events\Hook::applyFilters('forum.navigation.personal', $personalLinks, [
                'locale' => $locale,
                'user_id' => $userId,
                'tenant_id' => $tenantId,
            ]);
        }

        $categories = [];
        if ($this->categoryRepo !== null) {
            $criteria = [
                'is_active' => true,
                'parent_id' => null,
            ];
            $allCats = $this->categoryRepo->findBy($criteria, ['order_position' => 'ASC']);
            foreach ($allCats as $cat) {
                if ($cat instanceof Category) {
                    $slug = $cat->slug;
                    $url = $this->safeRoute('categories.show', ['slug' => $slug], $locale);
                    $categories[] = [
                        'id' => $cat->id,
                        'name' => $cat->name,
                        'slug' => $slug,
                        'url' => $url,
                        'icon' => $cat->icon ?? 'fa-folder',
                        'color' => $cat->color,
                    ];
                }
            }
        }

        $result = [
            'explore_links' => $exploreLinks,
            'content_links' => $contentLinks,
            'personal_links' => $personalLinks,
            'primary_links' => $exploreLinks,
            'user_links' => $personalLinks,
            'categories' => $categories,
            'cta' => [
                'label' => (string)__('theme.sidebar_nav.new_topic', [], $locale),
                'url' => $createUrl,
                'icon' => 'fa-pen-to-square',
            ],
        ];

        $this->menuDataCache[$cacheKey] = $result;
        return $result;
    }

    public function clearCache(): void
    {
        $this->menuDataCache = [];
    }
}
