<?php

declare(strict_types=1);

$controller = 'App\\Plugins\\OAuthPlugins\\Controllers\\AdminOAuthSettingsController';
$middleware = ['App\\Http\\Middlewares\\AdminAuthMiddleware'];

return [
    'admin.oauth.settings' => [
        'name' => 'admin.oauth.settings',
        'callback' => [$controller, 'index'],
        'methods' => ['GET'],
        'slug' => '/admin/plugins/oauth/{provider}',
        'middlewares' => $middleware,
        'permission' => 'plugin.manage',
    ],
    'admin.oauth.settings.update' => [
        'name' => 'admin.oauth.settings.update',
        'callback' => [$controller, 'update'],
        'methods' => ['POST'],
        'slug' => '/admin/plugins/oauth/{provider}',
        'middlewares' => $middleware,
        'permission' => 'plugin.manage',
    ],
];
