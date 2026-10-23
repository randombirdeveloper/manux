<?php

declare(strict_types=1);

namespace App\Plugins\CookieConsentPlugin;

use App\Core\Container;
use App\Events\Hook;
use App\Http\Router;
use App\Plugins\CookieConsentPlugin\Controllers\AdminCookieConsentController;
use App\Plugins\CookieConsentPlugin\Controllers\CookieConsentApiController;
use App\Plugins\CookieConsentPlugin\Controllers\CookieConsentPublicController;

final class CookieConsentPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return (string)__('plugins.cookie_consent.name');
    }

    public function getSlug(): string
    {
        return 'cookie_consent';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return (string)__('plugins.cookie_consent.author');
    }

    public function getDescription(): string
    {
        return (string)__('plugins.cookie_consent.description');
    }

    public function register(Container $container): void
    {
        (new CookieConsentPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        if ($container->has(Router::class)) {
            $this->registerRoutes($container->get(Router::class));
        }

        (new CookieConsentPluginServiceProvider())->boot($container);
    }

    public function registerRoutes(Router $router): void
    {
        if (!self::$attached) {
            return;
        }

        $router->get('/legal/kvkk', [CookieConsentPublicController::class, 'kvkk'], [], 'legal.kvkk');
        $router->get('/legal/cookies', [CookieConsentPublicController::class, 'cookies'], [], 'legal.cookies');
        $router->get('/legal/privacy', [CookieConsentPublicController::class, 'privacy'], [], 'legal.privacy');
        $router->get('/legal/terms', [CookieConsentPublicController::class, 'terms'], [], 'legal.terms');

        $router->get('/admin/cookie-consent', [AdminCookieConsentController::class, 'index'], [], 'admin.cookie_consent.index');
        $router->post('/admin/cookie-consent/settings', [AdminCookieConsentController::class, 'updateSettings'], [], 'admin.cookie_consent.settings.update');
        $router->delete('/admin/cookie-consent/logs/delete', [AdminCookieConsentController::class, 'purgeLogs'], [], 'admin.cookie_consent.logs.delete');

        $router->post('/api/v1/kvkk-compliance/save', [CookieConsentApiController::class, 'save'], [], 'api.v1.cookie_consent.save');
        $router->get('/api/v1/kvkk-compliance/status', [CookieConsentApiController::class, 'status'], [], 'api.v1.cookie_consent.status');
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }

    public function detach(): void
    {
        self::$attached = false;
        Hook::removeHooksByOwner('cookie_consent');
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return (new CookieConsentPluginServiceProvider())->migrations();
    }

    public function getConfigSchema(): array
    {
        return (new CookieConsentPluginServiceProvider())->getConfigSchema();
    }

    public function getSettings(): array
    {
        return [];
    }

    public function updateSettings(array $settings): void
    {
    }

    public function getSettingsRouteName(): string
    {
        return 'admin.cookie_consent.index';
    }
}
