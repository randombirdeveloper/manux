<?php

declare(strict_types=1);

namespace App\Plugins\BadgePlugin;

use App\Core\Container;
use App\Http\Controllers\Admin\AdminBadgeController;
use App\Http\Router;
use App\Plugins\BadgePlugin\Services\BadgeRecalculationService;
use App\Plugins\BadgePlugin\Services\BadgeRuleEvaluator;
use App\Plugins\PluginInterface;
use App\View\Theme\ThemeHookEngine;

class BadgePlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.badge.name');
    }

    public function getSlug(): string
    {
        return 'badge';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.badge.author');
    }

    public function getDescription(): string
    {
        return __('plugins.badge.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(AdminBadgeController::class);
        $container->singleton(BadgeRuleEvaluator::class);
        $container->singleton(BadgeRecalculationService::class);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        ThemeHookEngine::getInstance()->addHook('user_profile_badges', function (array $badges = []): string {
            if (!self::$attached || empty($badges)) {
                return '';
            }

            return \App\Core\FileLoader::capture('plugin.badge.views.badge_list', ['badges' => $badges]);
        });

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

        $router->get('/admin/badges', [AdminBadgeController::class, 'index']);
        $router->get('/admin/badges/add', [AdminBadgeController::class, 'add']);
        $router->post('/admin/badges', [AdminBadgeController::class, 'store']);
        $router->get('/admin/badges/edit/{id}', [AdminBadgeController::class, 'edit']);
        $router->post('/admin/badges/update/{id}', [AdminBadgeController::class, 'update']);
        $router->post('/admin/badges/delete/{id}', [AdminBadgeController::class, 'destroy']);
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
