<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Domain\Entities\Category;
use App\Modules\Experience\Domain\Repository\ThemeCustomizationRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;

class HeaderConfig
{
    private static ?self $instance = null;
    private array $config = [];
    private ?array $popularCategories = null;

    public function __construct(
        private readonly ?ThemeCustomizationRepositoryInterface $themeRepo = null,
        private readonly ?CategoryRepositoryInterface $categoryRepo = null
    ) {
        $this->loadConfiguration();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            $themeRepo = function_exists('app') && app()->has(ThemeCustomizationRepositoryInterface::class)
                ? app(ThemeCustomizationRepositoryInterface::class)
                : null;
            $catRepo = function_exists('app') && app()->has(CategoryRepositoryInterface::class)
                ? app(CategoryRepositoryInterface::class)
                : null;
            self::$instance = new self($themeRepo, $catRepo);
        }
        return self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }

    private function loadConfiguration(): void
    {
        $defaults = $this->getDefaults();

        $custom = [];
        if ($this->themeRepo !== null) {
            try {
                $tenantId = (string)($_SESSION['tenant_id'] ?? 'default');
                $activeTheme = function_exists('theme_name') ? (string)theme_name() : 'default';
                if ($activeTheme === '') {
                    $activeTheme = 'default';
                }
                $custom = $this->themeRepo->getCustomizations('default', $tenantId, 'header');
                if ($activeTheme !== 'default') {
                    $activeCustom = $this->themeRepo->getCustomizations($activeTheme, $tenantId, 'header');
                    if (!empty($activeCustom)) {
                        $custom = array_replace_recursive($custom, $activeCustom);
                    }
                }
                if (empty($custom['nav_order'])) {
                    $shellCustom = $this->themeRepo->getCustomizations($activeTheme, $tenantId, 'shell');
                    if (empty($shellCustom['nav_order']) && $activeTheme !== 'default') {
                        $shellCustom = $this->themeRepo->getCustomizations('default', $tenantId, 'shell');
                    }
                    if (!empty($shellCustom['nav_order'])) {
                        $custom['nav_order'] = $shellCustom['nav_order'];
                    }
                }
            } catch (\Throwable) {
                $custom = [];
            }
        }

        $this->config = array_replace_recursive($defaults, $custom);
    }

    public function getDefaults(): array
    {
        return [
            'header_type' => 'classic',
            'sticky_behavior' => 'sticky',
            'search_in_header' => true,
            'logo' => [
                'type' => 'text',
                'src' => '',
                'icon' => 'fa-fire-flame-curved',
                'alt_key' => 'components.navbar.brand',
                'text_key' => 'components.navbar.brand',
                'subtitle_key' => 'components.hero.subtitle',
            ],
            'primary_nav' => [
                [
                    'route' => 'forum.index',
                    'label_key' => 'components.navbar.home',
                    'url' => route('forum.index'),
                    'icon' => 'fa-house',
                ],
                [
                    'route' => 'categories.index',
                    'label_key' => 'components.navbar.categories',
                    'url' => route('categories.index'),
                    'icon' => 'fa-comments',
                ],
                [
                    'route' => 'threads.index',
                    'label_key' => 'components.navbar.threads',
                    'url' => route('threads.index'),
                    'icon' => 'fa-bolt',
                ],
                [
                    'route' => 'leaderboard.index',
                    'label_key' => 'gamification.leaderboard.title',
                    'url' => route('leaderboard.index'),
                    'icon' => 'fa-trophy',
                ],
            ],
            'utility_bar' => [
                'language_selector' => true,
                'notifications' => true,
                'account_menu' => true,
            ],
            'mobile' => [
                'hamburger' => true,
            ],
        ];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $keys = explode('.', $key);
        $value = $this->config;
        foreach ($keys as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }

    public function getPrimaryNav(): array
    {
        $nav = $this->get('primary_nav', []);
        if (!is_array($nav)) {
            $nav = [];
        }

        $existingRoutes = [];
        foreach ($nav as $item) {
            if (!empty($item['route'])) {
                $existingRoutes[$item['route']] = true;
            }
            if (!empty($item['url'])) {
                $existingRoutes[$item['url']] = true;
            }
        }

        $locale = function_exists('current_locale') ? (string)current_locale() : 'tr';
        $contentLinks = (array)\App\Events\Hook::applyFilters('forum.navigation.contents', [], [
            'locale' => $locale,
            'user_id' => (int)($_SESSION['user_id'] ?? 0),
            'tenant_id' => (string)($_SESSION['tenant_id'] ?? 'default'),
        ]);

        foreach ($contentLinks as $cItem) {
            $url = (string)($cItem['url'] ?? '');
            $key = (string)($cItem['key'] ?? '');
            $route = $key === 'blog' ? 'blog.index' : $key;
            if ($url !== '' && !isset($existingRoutes[$route]) && !isset($existingRoutes[$url])) {
                $existingRoutes[$route] = true;
                $existingRoutes[$url] = true;
                $nav[] = [
                    'route' => $route,
                    'label' => $cItem['label'] ?? null,
                    'label_key' => $key === 'blog' ? 'theme.sidebar_nav.blog' : ($cItem['label_key'] ?? null),
                    'url' => $url,
                    'icon' => $cItem['icon'] ?? 'fa-newspaper',
                ];
            }
        }

        if (!isset($existingRoutes['blog.index']) && class_exists(\App\Core\Routing\RouteCatalog::class)) {
            $catalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
            if ($catalog->has('blog.index')) {
                $blogUrl = function_exists('route') ? route('blog.index', [], $locale) : '/blog';
                $nav[] = [
                    'route' => 'blog.index',
                    'label_key' => 'theme.sidebar_nav.blog',
                    'url' => $blogUrl,
                    'icon' => 'fa-newspaper',
                ];
            }
        }

        $order = $this->get('nav_order') ?? $this->get('primary_nav_order');
        if (is_array($order) && !empty($order)) {
            $orderMap = array_flip(array_values(array_map('strval', $order)));
            usort($nav, static function (array $a, array $b) use ($orderMap): int {
                $keyA = (string)($a['route'] ?? ($a['url'] ?? ''));
                $keyB = (string)($b['route'] ?? ($b['url'] ?? ''));
                $cleanA = (string)preg_replace('#^/(?:tr|en|de|fr|es|it)(?=/|$)#', '', (string)parse_url($keyA, PHP_URL_PATH));
                $cleanA = rtrim($cleanA, '/') ?: '/';
                $cleanB = (string)preg_replace('#^/(?:tr|en|de|fr|es|it)(?=/|$)#', '', (string)parse_url($keyB, PHP_URL_PATH));
                $cleanB = rtrim($cleanB, '/') ?: '/';

                $posA = $orderMap[$keyA] ?? ($orderMap[$cleanA] ?? 999999);
                $posB = $orderMap[$keyB] ?? ($orderMap[$cleanB] ?? 999999);
                return $posA <=> $posB;
            });
        }

        return $nav;
    }

    public function isSticky(): bool
    {
        return $this->get('sticky_behavior') === 'sticky';
    }

    public function getLogoConfig(): array
    {
        $logo = $this->get('logo', []);
        return is_array($logo) ? $logo : [];
    }

    public function getUtilityConfig(): array
    {
        $util = $this->get('utility_bar', []);
        return is_array($util) ? $util : [];
    }

    public function getPopularCategories(int $limit = 8): array
    {
        if ($this->popularCategories !== null) {
            return $this->popularCategories;
        }

        $categories = [];
        $repo = $this->categoryRepo;
        if ($repo === null && function_exists('app') && app()->has(CategoryRepositoryInterface::class)) {
            $repo = app(CategoryRepositoryInterface::class);
        }

        if ($repo !== null) {
            try {
                $categories = $repo->findBy(
                    ['is_popular' => 1, 'is_active' => 1],
                    ['order_position' => 'ASC', 'id' => 'ASC'],
                    $limit
                );
            } catch (\Throwable) {
                $categories = [];
            }
        }

        $this->popularCategories = $categories;
        return $categories;
    }

    public function toArray(): array
    {
        return $this->config;
    }
}
