<?php

declare(strict_types=1);

namespace App\Plugins\AttachmentPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Http\Middlewares\SignedUrlMiddleware;
use App\Plugins\AttachmentPlugin\Components\AttachmentDisplayComponent;
use App\Plugins\AttachmentPlugin\Controllers\AdminAttachmentSettingsController;
use App\Plugins\AttachmentPlugin\Controllers\AttachmentApiController;
use App\Plugins\AttachmentPlugin\Services\AttachmentService;
use App\View\SlotRegistry;
use App\Queue\QueueInterface;

class AttachmentPlugin
{
    private static bool $attached = true;

    public function getName(): string
    {
        return __('plugins.attachment.name');
    }

    public function getSlug(): string
    {
        return 'attachment';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.attachment.author');
    }

    public function getDescription(): string
    {
        return __('plugins.attachment.description');
    }

    public function register(Container $container): void
    {
        (new AttachmentPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        (new AttachmentPluginServiceProvider())->boot($container);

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

        $router->get('/admin/attachments/settings', [AdminAttachmentSettingsController::class, 'index']);
        $router->post('/admin/attachments/settings', [AdminAttachmentSettingsController::class, 'update']);

        $router->post('/api/v1/attachments', [AttachmentApiController::class, 'store']);
        $router->post('/api/v1/attachments/upload', [AttachmentApiController::class, 'upload']);
        $router->post('/api/v1/attachments/import', [AttachmentApiController::class, 'import']);
        $router->get('/attachments/{id}/download', [AttachmentApiController::class, 'download']);
        $router->get('/attachments/private/{id}/download', [AttachmentApiController::class, 'download'], [SignedUrlMiddleware::class]);
        $router->get('/attachments/{id}/image/{variant}', [AttachmentApiController::class, 'image']);
        $router->delete('/api/v1/attachments/{id}', [AttachmentApiController::class, 'destroy']);
        $router->post('/api/v1/attachments/delete/{id}', [AttachmentApiController::class, 'delete']);
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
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
