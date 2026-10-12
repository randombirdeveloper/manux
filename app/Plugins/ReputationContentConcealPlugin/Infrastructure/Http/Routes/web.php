<?php

declare(strict_types=1);

return [
    'admin.conceal.settings' => ['name' => 'admin.conceal.settings', 'callback' => ['App\\Plugins\\ReputationContentConcealPlugin\\Controllers\\AdminConcealSettingsController', 'index'], 'methods' => ['GET'], 'slug' => '/admin/conceal/settings', 'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'], 'permission' => 'plugin.manage'],
    'admin.conceal.settings.update' => ['name' => 'admin.conceal.settings.update', 'callback' => ['App\\Plugins\\ReputationContentConcealPlugin\\Controllers\\AdminConcealSettingsController', 'update'], 'methods' => ['POST'], 'slug' => '/admin/conceal/settings', 'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'], 'permission' => 'plugin.manage'],
];
