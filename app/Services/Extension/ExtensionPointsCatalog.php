<?php

declare(strict_types=1);

namespace App\Services\Extension;

final class ExtensionPointsCatalog
{
    public static function all(): array
    {
        return [
            'slots' => self::getSlots(),
            'hooks' => self::getHooks(),
            'events' => self::getEvents(),
            'service_tags' => self::getServiceTags(),
            'contributions' => self::getContributionKinds(),
        ];
    }

    public static function getSlots(): array
    {
        return [
            'theme_header_start' => [
                'description' => 'Triggered at the very top of header before main navigation',
                'context' => 'header',
            ],
            'theme_header_end' => [
                'description' => 'Triggered at the end of header navigation',
                'context' => 'header',
            ],
            'theme_footer_start' => [
                'description' => 'Triggered at beginning of footer content area',
                'context' => 'footer',
            ],
            'theme_footer_end' => [
                'description' => 'Triggered at bottom of page before closing body tag',
                'context' => 'footer',
            ],
            'sidebar_top' => [
                'description' => 'Top area of standard sidebar layout',
                'context' => 'sidebar',
            ],
            'sidebar_bottom' => [
                'description' => 'Bottom area of standard sidebar layout',
                'context' => 'sidebar',
            ],
            'thread_actions' => [
                'description' => 'Action menu slot in thread view page',
                'context' => 'thread',
            ],
            'post_actions' => [
                'description' => 'Action menu slot for individual posts',
                'context' => 'post',
            ],
            'threads_editor_toolbar' => [
                'description' => 'Toolbar action slot for topic/thread editor',
                'context' => 'editor',
            ],
            'reply_editor_toolbar' => [
                'description' => 'Toolbar action slot for reply editor',
                'context' => 'editor',
            ],
            'user_profile_tabs' => [
                'description' => 'Tab bar slot on public user profile page',
                'context' => 'profile',
            ],
        ];
    }

    public static function getHooks(): array
    {
        return [
            'content.rendered' => [
                'type' => 'filter',
                'description' => 'Filters rendered post content HTML before display',
            ],
            'post.content.filter' => [
                'type' => 'filter',
                'description' => 'Filters raw post content before rendering',
            ],
            'comment.rendered' => [
                'type' => 'filter',
                'description' => 'Filters blog/media comments rendered HTML',
            ],
            'blog.comment.content.filter' => [
                'type' => 'filter',
                'description' => 'Filters raw comment content before markdown parse',
            ],
            'template.rendered.html' => [
                'type' => 'filter',
                'description' => 'Filters complete generated page HTML before response send',
            ],
            'theme_footer_social' => [
                'type' => 'action',
                'description' => 'Invoked when social media icons/links are rendered in footer',
            ],
        ];
    }

    public static function getEvents(): array
    {
        return [
            'user.registered' => [
                'description' => 'Dispatched immediately when a new user finishes registration',
            ],
            'user.authenticated' => [
                'description' => 'Dispatched upon successful user authentication session creation',
            ],
            'thread.created' => [
                'description' => 'Dispatched when a new topic thread is published',
            ],
            'thread.updated' => [
                'description' => 'Dispatched when thread metadata or content is modified',
            ],
            'post.created' => [
                'description' => 'Dispatched when a new reply post is published',
            ],
            'reaction.added' => [
                'description' => 'Dispatched when a user reacts to a post or comment',
            ],
        ];
    }

    public static function getServiceTags(): array
    {
        return [
            'content_block.contributor' => [
                'interface' => 'App\Plugins\Contracts\ContentBlockContributorInterface',
                'description' => 'Provides custom bbcode/block rendering for rich content',
            ],
            'external_list.provider' => [
                'interface' => 'App\Plugins\Contracts\ExternalListProviderInterface',
                'description' => 'External platform media syncing (AniList, Kitsu, MAL)',
            ],
            'release.source' => [
                'interface' => 'App\Plugins\Contracts\ReleaseSourceInterface',
                'description' => 'Automated airing schedule and release data feed',
            ],
            'scene_search.provider' => [
                'interface' => 'App\Plugins\Contracts\SceneSearchProviderInterface',
                'description' => 'Visual anime screenshot/scene search service provider',
            ],
            'spotlight.contributor' => [
                'interface' => 'App\Plugins\Contracts\SpotlightContributorInterface',
                'description' => 'Items highlighted in platform spotlight/discovery widgets',
            ],
            'health_check' => [
                'interface' => 'App\Contracts\HealthCheckInterface',
                'description' => 'Custom health check diagnostic runner',
            ],
            'sitemap.provider' => [
                'interface' => 'App\Seo\Sitemap\SitemapProviderInterface',
                'description' => 'Dynamic XML sitemap section generator',
            ],
        ];
    }

    public static function getContributionKinds(): array
    {
        return [
            'routes' => ['description' => 'HTTP Web, API, and Admin routes'],
            'commands' => ['description' => 'Console CLI commands'],
            'middlewares' => ['description' => 'HTTP request pipeline middlewares'],
            'views' => ['description' => 'Template view directories and namespaces'],
            'translations' => ['description' => 'i18n locale files and namespaces'],
            'assets' => ['description' => 'Static stylesheets and JavaScript bundles'],
            'permissions' => ['description' => 'RBAC permission definitions and defaults'],
            'navigation' => ['description' => 'Admin and user navigation menu items'],
            'schedule' => ['description' => 'Cron and background job execution definitions'],
            'seo' => ['description' => 'OpenGraph, Twitter card, and meta tag resolvers'],
            'sitemap' => ['description' => 'Sitemap generators and indices'],
            'migration' => ['description' => 'Database schema migrations'],
        ];
    }
}
