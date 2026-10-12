<?php

declare(strict_types=1);

$controller = 'App\\Plugins\\WarningSystemPlugin\\Controllers\\AdminWarningController';
$middleware = ['App\\Http\\Middlewares\\AdminAuthMiddleware'];

return [
    'admin.warnings' => ['name' => 'admin.warnings', 'callback' => [$controller, 'index'], 'methods' => ['GET'], 'slug' => '/admin/warnings', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.warnings.reasons.store' => ['name' => 'admin.warnings.reasons.store', 'callback' => [$controller, 'storeReason'], 'methods' => ['POST'], 'slug' => '/admin/warnings/reasons', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.warnings.reasons.edit' => ['name' => 'admin.warnings.reasons.edit', 'callback' => [$controller, 'editReason'], 'methods' => ['GET'], 'slug' => '/admin/warnings/reasons/edit/{id}', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.warnings.reasons.update' => ['name' => 'admin.warnings.reasons.update', 'callback' => [$controller, 'updateReason'], 'methods' => ['POST'], 'slug' => '/admin/warnings/reasons/update/{id}', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.warnings.reasons.delete' => ['name' => 'admin.warnings.reasons.delete', 'callback' => [$controller, 'destroyReason'], 'methods' => ['DELETE'], 'slug' => '/admin/warnings/reasons/delete/{id}', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
];
