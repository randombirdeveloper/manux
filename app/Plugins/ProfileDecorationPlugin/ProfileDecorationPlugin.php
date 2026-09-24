<?php

declare(strict_types=1);

namespace App\Plugins\ProfileDecorationPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\PluginInterface;
use App\Plugins\ProfileDecorationPlugin\Components\AvatarFrameComponent;
use App\Plugins\ProfileDecorationPlugin\Components\ProfileBannerComponent;
use App\Plugins\ProfileDecorationPlugin\Controllers\AdminAvatarFrameController;
use App\Plugins\ProfileDecorationPlugin\Controllers\ProfileDecorationApiController;
use App\Plugins\ProfileDecorationPlugin\Services\DecorationService;
use App\View\SlotRegistry;

class ProfileDecorationPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.profile_decoration.name');
    }

    public function getSlug(): string
    {
        return 'profile_decoration';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.profile_decoration.author');
    }

    public function getDescription(): string
    {
        return __('plugins.profile_decoration.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(DecorationService::class, function () {
            return new DecorationService();
        });
        $container->singleton(AdminAvatarFrameController::class, function () {
            return new AdminAvatarFrameController();
        });
        $container->singleton(ProfileDecorationApiController::class, function () {
            return new ProfileDecorationApiController();
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        SlotRegistry::register('user.avatar', AvatarFrameComponent::class);
        SlotRegistry::register('profile.header', ProfileBannerComponent::class);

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

        $router->get('/admin/avatar-frames', [AdminAvatarFrameController::class, 'index']);
        $router->post('/admin/avatar-frames', [AdminAvatarFrameController::class, 'store']);
        $router->get('/admin/avatar-frames/edit/{id}', [AdminAvatarFrameController::class, 'edit']);
        $router->post('/admin/avatar-frames/update/{id}', [AdminAvatarFrameController::class, 'update']);
        $router->delete('/admin/avatar-frames/delete/{id}', [AdminAvatarFrameController::class, 'destroy']);

        $router->get('/api/v1/decorations/frames', [ProfileDecorationApiController::class, 'availableFrames']);
        $router->post('/api/v1/decorations/equip-frame', [ProfileDecorationApiController::class, 'equipFrame']);
        $router->post('/api/v1/decorations/banner', [ProfileDecorationApiController::class, 'setBanner']);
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
