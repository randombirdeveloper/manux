<?php

declare(strict_types=1);

return [
    'admin.drafts.settings' => ['name' => 'admin.drafts.settings', 'callback' => ['App\\Plugins\\TopicDraftPlugin\\Controllers\\AdminDraftSettingsController', 'index'], 'methods' => ['GET'], 'slug' => '/admin/drafts/settings', 'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'], 'permission' => 'plugin.manage'],
    'admin.drafts.settings.update' => ['name' => 'admin.drafts.settings.update', 'callback' => ['App\\Plugins\\TopicDraftPlugin\\Controllers\\AdminDraftSettingsController', 'update'], 'methods' => ['POST'], 'slug' => '/admin/drafts/settings', 'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'], 'permission' => 'plugin.manage'],
];
