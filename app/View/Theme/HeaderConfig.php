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
                $custom = $this->themeRepo->getCustomizations('default', $tenantId, 'header');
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
                    'label_key' => 'components.navbar.home',
                    'url' => route('forum.index'),
                    'icon' => 'fa-house',
                ],
                [
                    'label_key' => 'components.navbar.categories',
                    'url' => route('categories.index'),
                    'icon' => 'fa-comments',
                ],
                [
                    'label_key' => 'components.navbar.threads',
                    'url' => route('threads.index'),
                    'icon' => 'fa-bolt',
                ],
                [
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
        return is_array($nav) ? $nav : [];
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
