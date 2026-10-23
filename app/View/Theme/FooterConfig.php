<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Core\Routing\RouteCatalog;
use App\Events\Hook;

class FooterConfig
{
    private static ?self $instance = null;

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }

    public function getNavigationSections(?string $locale = null): array
    {
        $locale = $locale ?? (function_exists('current_locale') ? (string)current_locale() : 'tr');

        $threadsUrl = function_exists('route') ? route('threads.index', [], $locale) : '/threads';
        $popularSeparator = str_contains($threadsUrl, '?') ? '&' : '?';
        $popularThreadsUrl = $threadsUrl . $popularSeparator . 'sort=popular';
        $homeUrl = function_exists('route') ? route('forum.index', [], $locale) : '/';
        $categoriesUrl = function_exists('route') ? route('categories.index', [], $locale) : '/categories';
        $leaderboardUrl = function_exists('route') ? route('leaderboard.index', [], $locale) : '/leaderboard';
        $searchUrl = function_exists('route') ? route('search.results', [], $locale) : '/search';

        $hasBlogRoute = function_exists('route')
            && class_exists(RouteCatalog::class)
            && RouteCatalog::getDefaultInstance()->has('blog.index');
        $blogUrl = $hasBlogRoute ? route('blog.index', [], $locale) : null;

        $hasDiscoveryRoute = function_exists('route')
            && class_exists(RouteCatalog::class)
            && RouteCatalog::getDefaultInstance()->has('discovery.index');
        $discoveryUrl = $hasDiscoveryRoute ? route('discovery.index', [], $locale) : null;

        $hasTermsRoute = function_exists('route')
            && class_exists(RouteCatalog::class)
            && RouteCatalog::getDefaultInstance()->has('legal.terms');
        $termsUrl = $hasTermsRoute ? route('legal.terms', [], $locale) : null;

        $hasPrivacyRoute = function_exists('route')
            && class_exists(RouteCatalog::class)
            && RouteCatalog::getDefaultInstance()->has('legal.privacy');
        $privacyUrl = $hasPrivacyRoute ? route('legal.privacy', [], $locale) : null;

        $hasContactRoute = function_exists('route')
            && class_exists(RouteCatalog::class)
            && RouteCatalog::getDefaultInstance()->has('contact');
        $contactUrl = $hasContactRoute ? route('contact', [], $locale) : null;

        $communityLinks = [
            [
                'key' => 'home',
                'label_key' => 'theme.sidebar_nav.home',
                'url' => $homeUrl,
                'icon' => 'fa-house',
            ],
            [
                'key' => 'categories',
                'label_key' => 'theme.sidebar_nav.all_categories',
                'url' => $categoriesUrl,
                'icon' => 'fa-folder-tree',
            ],
            [
                'key' => 'threads',
                'label_key' => 'components.navbar.threads',
                'url' => $threadsUrl,
                'icon' => 'fa-bolt',
            ],
            [
                'key' => 'popular',
                'label_key' => 'theme.sidebar_nav.popular',
                'url' => $popularThreadsUrl,
                'icon' => 'fa-fire',
            ],
            [
                'key' => 'leaderboard',
                'label_key' => 'gamification.leaderboard.title',
                'url' => $leaderboardUrl,
                'icon' => 'fa-trophy',
            ],
        ];

        $exploreLinks = [];
        if ($blogUrl !== null) {
            $exploreLinks[] = [
                'key' => 'blog',
                'label_key' => 'theme.sidebar_nav.blog',
                'url' => $blogUrl,
                'icon' => 'fa-newspaper',
            ];
        }

        if ($discoveryUrl !== null) {
            $exploreLinks[] = [
                'key' => 'explore',
                'label_key' => 'theme.sidebar_nav.explore',
                'url' => $discoveryUrl,
                'icon' => 'fa-compass',
            ];
        }

        $exploreLinks[] = [
            'key' => 'search',
            'label_key' => 'theme.header.search_placeholder',
            'url' => $searchUrl,
            'icon' => 'fa-magnifying-glass',
        ];

        if ($termsUrl !== null) {
            $exploreLinks[] = [
                'key' => 'terms',
                'label_key' => 'theme.footer.terms',
                'url' => $termsUrl,
                'icon' => 'fa-scale-balanced',
            ];
        }

        if ($privacyUrl !== null) {
            $exploreLinks[] = [
                'key' => 'privacy',
                'label_key' => 'theme.footer.privacy',
                'url' => $privacyUrl,
                'icon' => 'fa-shield-halved',
            ];
        }

        if ($contactUrl !== null) {
            $exploreLinks[] = [
                'key' => 'contact',
                'label_key' => 'theme.footer.contact',
                'url' => $contactUrl,
                'icon' => 'fa-envelope',
            ];
        }

        $sections = [
            'community' => [
                'key' => 'community',
                'shell_col' => 'community-links',
                'title_key' => 'theme.footer.community',
                'links' => $communityLinks,
            ],
            'explore' => [
                'key' => 'explore',
                'shell_col' => 'explore-links',
                'title_key' => 'theme.footer.navigation',
                'links' => $exploreLinks,
            ],
        ];

        $context = [
            'locale' => $locale,
            'user_id' => (int)($_SESSION['user_id'] ?? 0),
            'tenant_id' => (string)($_SESSION['tenant_id'] ?? 'default'),
        ];

        return (array)Hook::applyFilters('forum.navigation.footer', $sections, $context);
    }

    public function renderLink(array $item): string
    {
        $url = sanitize((string)($item['url'] ?? '#'));
        $labelKey = (string)($item['label_key'] ?? '');
        $label = !empty($labelKey) ? (string)__($labelKey) : (string)($item['label'] ?? '');
        $label = sanitize($label);
        $icon = sanitize((string)($item['icon'] ?? 'fa-angle-right'));

        return "<a href='{$url}' class='footer-nav-link'><i class='fa-solid {$icon} footer-nav-link__icon' aria-hidden='true'></i><span>{$label}</span></a>";
    }
}
