<?php

declare(strict_types=1);

return [
    'admin.attachments.settings' => ['name' => 'admin.attachments.settings', 'callback' => ['App\\Plugins\\AttachmentPlugin\\Controllers\\AdminAttachmentSettingsController', 'index'], 'methods' => ['GET'], 'slug' => '/admin/attachments/settings', 'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'], 'permission' => 'plugin.manage'],
    'admin.attachments.settings.update' => ['name' => 'admin.attachments.settings.update', 'callback' => ['App\\Plugins\\AttachmentPlugin\\Controllers\\AdminAttachmentSettingsController', 'update'], 'methods' => ['POST'], 'slug' => '/admin/attachments/settings', 'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'], 'permission' => 'plugin.manage'],
    'api.attachments.download' => ['name' => 'api.attachments.download', 'callback' => ['App\\Plugins\\AttachmentPlugin\\Controllers\\AttachmentApiController', 'download'], 'methods' => ['GET'], 'slug' => '/attachments/{id}/download'],
    'attachments.private.download' => ['name' => 'attachments.private.download', 'callback' => ['App\\Plugins\\AttachmentPlugin\\Controllers\\AttachmentApiController', 'download'], 'methods' => ['GET'], 'slug' => '/attachments/private/{id}/download', 'middlewares' => ['App\\Http\\Middlewares\\SignedUrlMiddleware']],
    'attachments.image' => ['name' => 'attachments.image', 'callback' => ['App\\Plugins\\AttachmentPlugin\\Controllers\\AttachmentApiController', 'image'], 'methods' => ['GET'], 'slug' => '/attachments/{id}/image/{variant}'],
];
