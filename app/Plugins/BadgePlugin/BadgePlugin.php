<?php

declare(strict_types=1);

namespace App\Plugins\BadgePlugin;

use App\Core\Container;
use App\Http\Controllers\Admin\AdminBadgeController;
use App\Http\Router;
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
        $container->singleton(AdminBadgeController::class, function () {
            return new AdminBadgeController();
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        ThemeHookEngine::getInstance()->addHook('user_profile_badges', function (array $badges = []): string {
            if (!self::$attached || empty($badges)) {
                return '';
            }

            $html = '<div class="flex items-center gap-2 flex-wrap my-2">';
            foreach ($badges as $badge) {
                $name = htmlspecialchars((string)($badge['name'] ?? ''), ENT_QUOTES, 'UTF-8');
                $icon = htmlspecialchars((string)($badge['icon'] ?? 'fa-solid fa-award'), ENT_QUOTES, 'UTF-8');
                $color = htmlspecialchars((string)($badge['color'] ?? '#6366F1'), ENT_QUOTES, 'UTF-8');

                $html .= "<span class=\"inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-dark-bg border border-dark-border text-white shadow-sm\" data-badge-color=\"{$color}\" title=\"{$name}\"><i class=\"{$icon}\"></i><span>{$name}</span></span>";
            }
            $html .= '</div>';

            return $html;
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
