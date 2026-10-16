<?php

declare(strict_types=1);

namespace App\Plugins\OAuthPlugins;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\OAuthPlugins\Controllers\AdminOAuthSettingsController;

class FacebookAuthPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.oauth.facebook_name');
    }

    public function getSlug(): string
    {
        return 'oauth_facebook';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.oauth.author');
    }

    public function getDescription(): string
    {
        return __('plugins.oauth.facebook_description');
    }

    public function register(Container $container): void
    {
        $container->singleton(AdminOAuthSettingsController::class, function () {
            return new AdminOAuthSettingsController();
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        if ($container->has(Router::class)) {
            $router = $container->get(Router::class);
            $this->registerRoutes($router);
        }
    }

    public function registerRoutes(Router $router): void
    {
        if (!self::$attached) {
            return;
        }

        $router->get('/admin/plugins/oauth/facebook', function ($req) {
            return app(AdminOAuthSettingsController::class)->index($req, 'facebook');
        });
        $router->post('/admin/plugins/oauth/facebook', function ($req) {
            return app(AdminOAuthSettingsController::class)->update($req, 'facebook');
        });
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return [];
    }
}
