<?php

declare(strict_types=1);

$adminController = 'App\\Plugins\\CookieConsentPlugin\\Controllers\\AdminCookieConsentController';
$publicController = 'App\\Plugins\\CookieConsentPlugin\\Controllers\\CookieConsentPublicController';
$adminMiddleware = ['App\\Http\\Middlewares\\AdminAuthMiddleware'];

return [
    'legal.kvkk' => ['name' => 'legal.kvkk', 'callback' => [$publicController, 'kvkk'], 'methods' => ['GET'], 'slug' => '/legal/kvkk'],
    'legal.cookies' => ['name' => 'legal.cookies', 'callback' => [$publicController, 'cookies'], 'methods' => ['GET'], 'slug' => '/legal/cookies'],
    'legal.privacy' => ['name' => 'legal.privacy', 'callback' => [$publicController, 'privacy'], 'methods' => ['GET'], 'slug' => '/legal/privacy'],
    'legal.terms' => ['name' => 'legal.terms', 'callback' => [$publicController, 'terms'], 'methods' => ['GET'], 'slug' => '/legal/terms'],
    'admin.cookie_consent.index' => ['name' => 'admin.cookie_consent.index', 'callback' => [$adminController, 'index'], 'methods' => ['GET'], 'slug' => '/admin/cookie-consent', 'middlewares' => $adminMiddleware, 'permission' => 'plugin.manage'],
    'admin.cookie_consent.settings.update' => ['name' => 'admin.cookie_consent.settings.update', 'callback' => [$adminController, 'updateSettings'], 'methods' => ['POST'], 'slug' => '/admin/cookie-consent/settings', 'middlewares' => $adminMiddleware, 'permission' => 'plugin.manage'],
    'admin.cookie_consent.logs.delete' => ['name' => 'admin.cookie_consent.logs.delete', 'callback' => [$adminController, 'purgeLogs'], 'methods' => ['DELETE'], 'slug' => '/admin/cookie-consent/logs/delete', 'middlewares' => $adminMiddleware, 'permission' => 'plugin.manage'],
];
