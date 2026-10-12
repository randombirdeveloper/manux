<?php

declare(strict_types=1);

$controller = 'App\\Plugins\\ContentShieldPlugin\\Controllers\\AdminContentShieldController';
$middleware = ['App\\Http\\Middlewares\\AdminAuthMiddleware'];

return [
    'admin.content_shield.index' => ['name' => 'admin.content_shield.index', 'callback' => [$controller, 'index'], 'methods' => ['GET'], 'slug' => '/admin/content-shield', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.content_shield.rules' => ['name' => 'admin.content_shield.rules', 'callback' => [$controller, 'rules'], 'methods' => ['GET'], 'slug' => '/admin/content-shield/rules', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.content_shield.rules.store' => ['name' => 'admin.content_shield.rules.store', 'callback' => [$controller, 'storeRule'], 'methods' => ['POST'], 'slug' => '/admin/content-shield/rules/store', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.content_shield.rules.delete' => ['name' => 'admin.content_shield.rules.delete', 'callback' => [$controller, 'destroyRule'], 'methods' => ['DELETE'], 'slug' => '/admin/content-shield/rules/delete/{id}', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.content_shield.whitelist' => ['name' => 'admin.content_shield.whitelist', 'callback' => [$controller, 'whitelist'], 'methods' => ['GET'], 'slug' => '/admin/content-shield/whitelist', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.content_shield.whitelist.store' => ['name' => 'admin.content_shield.whitelist.store', 'callback' => [$controller, 'storeWhitelist'], 'methods' => ['POST'], 'slug' => '/admin/content-shield/whitelist/store', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.content_shield.whitelist.delete' => ['name' => 'admin.content_shield.whitelist.delete', 'callback' => [$controller, 'destroyWhitelist'], 'methods' => ['DELETE'], 'slug' => '/admin/content-shield/whitelist/delete/{id}', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.content_shield.sandbox' => ['name' => 'admin.content_shield.sandbox', 'callback' => [$controller, 'sandbox'], 'methods' => ['GET'], 'slug' => '/admin/content-shield/sandbox', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.content_shield.incidents.confirm' => ['name' => 'admin.content_shield.incidents.confirm', 'callback' => [$controller, 'confirmIncident'], 'methods' => ['POST'], 'slug' => '/admin/content-shield/incidents/confirm/{id}', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.content_shield.incidents.dismiss' => ['name' => 'admin.content_shield.incidents.dismiss', 'callback' => [$controller, 'dismissIncident'], 'methods' => ['POST'], 'slug' => '/admin/content-shield/incidents/dismiss/{id}', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
];
