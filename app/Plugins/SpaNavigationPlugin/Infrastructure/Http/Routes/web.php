<?php

declare(strict_types=1);

return [
    'navigation.speculation_rules' => ['name' => 'navigation.speculation_rules', 'callback' => ['App\\Plugins\\SpaNavigationPlugin\\Controllers\\SpeculationRulesController', 'index'], 'methods' => ['GET'], 'slug' => '/navigation/speculation-rules.json', 'middlewares' => [], 'permission' => null],
    'admin.spa' => ['name' => 'admin.spa', 'callback' => ['App\\Plugins\\SpaNavigationPlugin\\Controllers\\AdminSpaNavigationController', 'index'], 'methods' => ['GET'], 'slug' => '/admin/plugins/spa-navigation', 'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'], 'permission' => 'plugin.manage'],
    'admin.spa.update' => ['name' => 'admin.spa.update', 'callback' => ['App\\Plugins\\SpaNavigationPlugin\\Controllers\\AdminSpaNavigationController', 'update'], 'methods' => ['POST'], 'slug' => '/admin/plugins/spa-navigation', 'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'], 'permission' => 'plugin.manage'],
];
