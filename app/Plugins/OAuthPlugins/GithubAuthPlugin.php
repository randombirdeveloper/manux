<?php

declare(strict_types=1);

namespace App\Plugins\OAuthPlugins;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\OAuthPlugins\Controllers\AdminOAuthSettingsController;

class GithubAuthPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.oauth.github_name');
    }

    public function getSlug(): string
    {
        return 'oauth_github';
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
        return __('plugins.oauth.github_description');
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

        $router->get('/admin/plugins/oauth/github', function ($req) {
            return app(AdminOAuthSettingsController::class)->index($req, 'github');
        });
        $router->post('/admin/plugins/oauth/github', function ($req) {
            return app(AdminOAuthSettingsController::class)->update($req, 'github');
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
