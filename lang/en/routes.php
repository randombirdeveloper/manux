<?php

declare(strict_types=1);

return [
    'admin_prefix' => '/admin',
    'home' => '/',
    'dashboard' => '',
    'builder' => '/builder/{slug}',
    'themes_customize' => '/themes/customize',
    'ui_showcase' => '/ui-showcase',
    'plugins' => '/plugins',
    'themes' => '/themes',
    'languages' => '/languages',
    'categories' => '/categories',
    'topics' => '/topics',
    'members' => '/members',
    'roles' => '/roles',
    'contact' => '/contact',
    'social' => '/social',
    'private_messages' => '/private-messages',
    'settings' => '/settings',
    'thread_show' => '/thread/{id}',
    'category_show' => '/category/{slug}',
    'user_profile' => '/user/{id}',
    'login' => '/login',
    'register' => '/register',
    'healthz' => '/healthz',
    'readyz' => '/readyz',
    'metrics' => '/metrics',
    'graphql' => '/graphql',
    'static_themes' => '/themes/{path:.*}',
    'static_assets' => '/assets/{path:.*}',
];
