<?php

declare(strict_types=1);

return [
    'admin.avatar_frames' => [
        'name' => 'admin.avatar_frames',
        'callback' => [
            'App\\Plugins\\ProfileDecorationPlugin\\Controllers\\AdminAvatarFrameController',
            'index',
        ],
        'methods' => ['GET'],
        'href' => 'routes.avatar_frames',
        'prefix_href' => 'routes.admin_prefix',
        'slug' => '/avatar-frames',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'system.settings',
        'plugin' => 'profile_decoration',
    ],
    'admin.avatar_frames.store' => [
        'name' => 'admin.avatar_frames.store',
        'callback' => [
            'App\\Plugins\\ProfileDecorationPlugin\\Controllers\\AdminAvatarFrameController',
            'store',
        ],
        'methods' => ['POST'],
        'href' => 'routes.avatar_frames',
        'prefix_href' => 'routes.admin_prefix',
        'slug' => '/avatar-frames',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'system.settings',
        'plugin' => 'profile_decoration',
    ],
    'admin.avatar_frames.edit' => [
        'name' => 'admin.avatar_frames.edit',
        'callback' => [
            'App\\Plugins\\ProfileDecorationPlugin\\Controllers\\AdminAvatarFrameController',
            'edit',
        ],
        'methods' => ['GET'],
        'href' => 'routes.avatar_frames',
        'prefix_href' => 'routes.admin_prefix',
        'slug' => '/avatar-frames/edit/{id}',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'system.settings',
        'plugin' => 'profile_decoration',
    ],
    'admin.avatar_frames.update' => [
        'name' => 'admin.avatar_frames.update',
        'callback' => [
            'App\\Plugins\\ProfileDecorationPlugin\\Controllers\\AdminAvatarFrameController',
            'update',
        ],
        'methods' => ['POST'],
        'href' => 'routes.avatar_frames',
        'prefix_href' => 'routes.admin_prefix',
        'slug' => '/avatar-frames/update/{id}',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'system.settings',
        'plugin' => 'profile_decoration',
    ],
    'admin.avatar_frames.delete' => [
        'name' => 'admin.avatar_frames.delete',
        'callback' => [
            'App\\Plugins\\ProfileDecorationPlugin\\Controllers\\AdminAvatarFrameController',
            'destroy',
        ],
        'methods' => ['DELETE'],
        'href' => 'routes.avatar_frames',
        'prefix_href' => 'routes.admin_prefix',
        'slug' => '/avatar-frames/delete/{id}',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'system.settings',
        'plugin' => 'profile_decoration',
    ],
];
