<?php

declare(strict_types=1);

namespace App\Plugins\ReputationContentConcealPlugin;

use App\Core\Container;
use App\Domain\Enums\UserRole;
use App\Events\Hook;
use App\Http\Router;
use App\Plugins\ReputationContentConcealPlugin\Controllers\AdminConcealSettingsController;
use App\Plugins\ReputationContentConcealPlugin\Services\ConcealEngine;
use App\View\ShortcodeEngine;

class ReputationContentConcealPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.reputation_conceal.name');
    }

    public function getSlug(): string
    {
        return 'reputation_conceal';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.reputation_conceal.author');
    }

    public function getDescription(): string
    {
        return __('plugins.reputation_conceal.description');
    }

    public function register(Container $container): void
    {
        (new ReputationContentConcealPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        (new ReputationContentConcealPluginServiceProvider())->boot($container);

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

        $router->get('/admin/conceal/settings', [AdminConcealSettingsController::class, 'index']);
        $router->post('/admin/conceal/settings', [AdminConcealSettingsController::class, 'update']);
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
