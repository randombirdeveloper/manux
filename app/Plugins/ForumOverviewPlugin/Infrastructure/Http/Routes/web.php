<?php

declare(strict_types=1);

return [
    'admin.plugins.forum_overview' => [
        'name' => 'admin.plugins.forum_overview',
        'callback' => [
            'App\\Plugins\\ForumOverviewPlugin\\Controllers\\AdminForumOverviewController',
            'index',
        ],
        'methods' => ['GET'],
        'href' => 'routes.plugins_forum_overview',
        'prefix_href' => 'routes.admin_prefix',
        'slug' => '/plugins/forum-overview',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'plugin.manage',
        'plugin' => 'forum_overview',
    ],
    'admin.plugins.forum_overview.save' => [
        'name' => 'admin.plugins.forum_overview.save',
        'callback' => [
            'App\\Plugins\\ForumOverviewPlugin\\Controllers\\AdminForumOverviewController',
            'update',
        ],
        'methods' => ['POST'],
        'href' => 'routes.plugins_forum_overview_save',
        'prefix_href' => 'routes.admin_prefix',
        'slug' => '/plugins/forum-overview',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'plugin.manage',
        'plugin' => 'forum_overview',
    ],
    'admin.plugins.forum_overview.reset' => [
        'name' => 'admin.plugins.forum_overview.reset',
        'callback' => [
            'App\\Plugins\\ForumOverviewPlugin\\Controllers\\AdminForumOverviewController',
            'reset',
        ],
        'methods' => ['DELETE', 'POST'],
        'href' => 'routes.plugins_forum_overview_reset',
        'prefix_href' => 'routes.admin_prefix',
        'slug' => '/plugins/forum-overview/settings',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'plugin.manage',
        'plugin' => 'forum_overview',
    ],
    'forum_overview.fragment' => [
        'name' => 'forum_overview.fragment',
        'callback' => [
            'App\\Plugins\\ForumOverviewPlugin\\Controllers\\ForumOverviewPublicController',
            'fragment',
        ],
        'methods' => ['GET'],
        'slug' => '/overview/fragment',
        'path' => '/overview/fragment',
        'middlewares' => [],
        'plugin' => 'forum_overview',
    ],
];
