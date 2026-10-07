<?php

declare(strict_types=1);

return [
    'admin.migration' => [
        'name' => 'admin.migration',
        'callback' => [
            0 => 'App\\Modules\\Migration\\Infrastructure\\Http\\Controllers\\Web\\AdminMigrationWebController',
            1 => 'index',
        ],
        'methods' => ['GET'],
        'href' => 'routes.migration',
        'prefix_href' => 'routes.admin_prefix',
        'slug' => '/migration',
        'prefix_slug' => '/admin',
        'middlewares' => [
            0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'migration.manage',
        'plugin' => null,
    ],
    'admin.migration.wizard' => [
        'name' => 'admin.migration.wizard',
        'callback' => [
            0 => 'App\\Modules\\Migration\\Infrastructure\\Http\\Controllers\\Web\\AdminMigrationWebController',
            1 => 'wizard',
        ],
        'methods' => ['GET'],
        'href' => 'routes.migration_wizard',
        'prefix_href' => 'routes.admin_prefix',
        'slug' => '/migration/wizard',
        'prefix_slug' => '/admin',
        'middlewares' => [
            0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'migration.manage',
        'plugin' => null,
    ],
    'admin.migration.report' => [
        'name' => 'admin.migration.report',
        'callback' => [
            0 => 'App\\Modules\\Migration\\Infrastructure\\Http\\Controllers\\Web\\AdminMigrationWebController',
            1 => 'report',
        ],
        'methods' => ['GET'],
        'href' => 'routes.migration_report',
        'prefix_href' => 'routes.admin_prefix',
        'slug' => '/migration/report/{uuid}',
        'prefix_slug' => '/admin',
        'middlewares' => [
            0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'migration.manage',
        'plugin' => null,
    ],
];
