<?php

declare(strict_types=1);

return [
    'admin.plugins.multi_lang.settings' => ['name' => 'admin.plugins.multi_lang.settings', 'callback' => ['App\\Plugins\\MultiLanguageContentPlugin\\Controllers\\AdminMultiLanguageSettingsController', 'index'], 'methods' => ['GET'], 'slug' => '/admin/plugins/multi-language/settings', 'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'], 'permission' => 'plugin.manage'],
    'admin.plugins.multi_lang.update' => ['name' => 'admin.plugins.multi_lang.update', 'callback' => ['App\\Plugins\\MultiLanguageContentPlugin\\Controllers\\AdminMultiLanguageSettingsController', 'update'], 'methods' => ['POST'], 'slug' => '/admin/plugins/multi-language/settings', 'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'], 'permission' => 'plugin.manage'],
];
