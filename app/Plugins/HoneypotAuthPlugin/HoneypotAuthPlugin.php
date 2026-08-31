<?php

declare(strict_types=1);

namespace App\Plugins\HoneypotAuthPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\HoneypotAuthPlugin\Controllers\FakeAdminLoginController;
use App\Plugins\HoneypotAuthPlugin\Migrations\CreateHoneypotLoginsTable;
use App\Plugins\PluginInterface;

class HoneypotAuthPlugin implements PluginInterface
{
    private static bool $attached = false;
    private string $routePath;

    public function __construct(string $routePath = '/honeypot-login')
    {
        $this->routePath = $routePath;
    }

    public function getName(): string
    {
        return __('plugins.honeypot.name');
    }

    public function getSlug(): string
    {
        return 'honeypot';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.honeypot.author');
    }

    public function getDescription(): string
    {
        return __('plugins.honeypot.name');
    }

    public function getRoutePath(): string
    {
        return $this->routePath;
    }

    public function setRoutePath(string $routePath): void
    {
        $this->routePath = '/' . ltrim($routePath, '/');
    }

    public function register(Container $container): void
    {
        $container->singleton(FakeAdminLoginController::class, function () {
            return new FakeAdminLoginController();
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

        $path = $this->routePath;
        $router->get($path, [FakeAdminLoginController::class, 'showLogin']);
        $router->post($path, [FakeAdminLoginController::class, 'handleLoginAttempt']);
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
        return [
            CreateHoneypotLoginsTable::class,
        ];
    }
}
