<?php

declare(strict_types=1);

return [
    'home' => '/',
    'admin_dashboard' => '/admin',
    'admin_builder' => '/admin/builder/{slug}',
    'admin_theme_customize' => '/admin/themes/customize',
    'admin_ui_showcase' => '/admin/ui-showcase',
    'admin_plugins' => '/admin/plugins',
    'admin_themes' => '/admin/themes',
    'admin_languages' => '/admin/languages',
    'admin_categories' => '/admin/categories',
    'admin_topics' => '/admin/topics',
    'admin_members' => '/admin/members',
    'admin_roles' => '/admin/roles',
    'admin_contact' => '/admin/contact',
    'admin_social' => '/admin/social',
    'admin_private_messages' => '/admin/private-messages',
    'admin_settings' => '/admin/settings',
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
