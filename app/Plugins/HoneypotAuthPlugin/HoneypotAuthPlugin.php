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
    private string $routePath;

    public function __construct(string $routePath = '/honeypot-login')
    {
        $this->routePath = $routePath;
    }

    public function getName(): string
    {
        return 'Honeypot Fake Admin Login Plugin';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return 'Manux Security Lab';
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
        $container->singleton(FakeAdminLoginController::class, function () use ($container) {
            return new FakeAdminLoginController();
        });
    }

    public function boot(Container $container): void
    {
        // Only register routes when booted / active
        if ($container->has(Router::class)) {
            /** @var Router $router */
            $router = $container->get(Router::class);
            $this->registerRoutes($router);
        }
    }

    public function registerRoutes(Router $router): void
    {
        $path = $this->routePath;
        $router->get($path, [FakeAdminLoginController::class, 'showLogin']);
        $router->post($path, [FakeAdminLoginController::class, 'handleLoginAttempt']);
    }

    public function getMigrations(): array
    {
        return [
            CreateHoneypotLoginsTable::class,
        ];
    }
}
