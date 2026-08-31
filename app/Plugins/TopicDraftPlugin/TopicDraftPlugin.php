<?php

declare(strict_types=1);

namespace App\Plugins\TopicDraftPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\PluginInterface;
use App\Plugins\TopicDraftPlugin\Controllers\AdminDraftSettingsController;
use App\Plugins\TopicDraftPlugin\Controllers\DraftApiController;

class TopicDraftPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.topic_draft.name');
    }

    public function getSlug(): string
    {
        return 'topic_draft';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.topic_draft.author');
    }

    public function getDescription(): string
    {
        return __('plugins.topic_draft.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(AdminDraftSettingsController::class, function () {
            return new AdminDraftSettingsController();
        });
        $container->singleton(DraftApiController::class, function () {
            return new DraftApiController();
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

        $router->get('/admin/drafts/settings', [AdminDraftSettingsController::class, 'index']);
        $router->post('/admin/drafts/settings', [AdminDraftSettingsController::class, 'update']);

        $router->get('/api/v1/drafts/get', [DraftApiController::class, 'get']);
        $router->post('/api/v1/drafts/save', [DraftApiController::class, 'save']);
        $router->post('/api/v1/drafts/delete', [DraftApiController::class, 'delete']);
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
