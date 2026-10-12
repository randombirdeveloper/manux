<?php

declare(strict_types=1);

return [
    'admin.antispam' => ['name' => 'admin.antispam', 'callback' => ['App\\Plugins\\AntiSpamPlugin\\Controllers\\AdminAntiSpamController', 'index'], 'methods' => ['GET'], 'slug' => '/admin/antispam', 'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'], 'permission' => 'plugin.manage'],
    'admin.antispam.update' => ['name' => 'admin.antispam.update', 'callback' => ['App\\Plugins\\AntiSpamPlugin\\Controllers\\AdminAntiSpamController', 'update'], 'methods' => ['POST'], 'slug' => '/admin/antispam', 'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'], 'permission' => 'plugin.manage'],
];
