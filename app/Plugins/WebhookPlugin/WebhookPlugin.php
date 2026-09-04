<?php

declare(strict_types=1);

namespace App\Plugins\WebhookPlugin;

use App\Core\Container;
use App\Http\Controllers\Admin\AdminWebhookController;
use App\Http\Controllers\Admin\AdminWebhookDeliveryController;
use App\Http\Router;
use App\Plugins\PluginInterface;

class WebhookPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.webhook.name');
    }

    public function getSlug(): string
    {
        return 'webhook';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.webhook.author');
    }

    public function getDescription(): string
    {
        return __('plugins.webhook.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(AdminWebhookController::class, function (Container $c) {
            $dispatcher = $c->get(\App\Webhooks\WebhookDispatcher::class);
            $translator = $c->get(\App\I18n\Translator::class);
            $responder = $c->get(\App\Http\Responders\AdminResponder::class);
            $webhooks = $c->has(\App\Modules\Operations\Domain\Repository\WebhookRepositoryInterface::class)
                ? $c->get(\App\Modules\Operations\Domain\Repository\WebhookRepositoryInterface::class)
                : null;

            return new AdminWebhookController(
                new \App\Application\Admin\Webhooks\WebhookCommandService($webhooks, $dispatcher),
                new \App\Application\Admin\Webhooks\WebhookQueryService($webhooks),
                $responder,
                $translator
            );
        });

        $container->singleton(AdminWebhookDeliveryController::class, function (Container $c) {
            $translator = $c->get(\App\I18n\Translator::class);
            $responder = $c->get(\App\Http\Responders\AdminResponder::class);
            $settings = $c->has(\App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface::class)
                ? $c->get(\App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface::class)
                : null;

            return new AdminWebhookDeliveryController(
                new \App\Application\Admin\Webhooks\WebhookDeliveryQueryService($settings),
                $responder,
                $translator
            );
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

        $router->get('/admin/webhooks', [AdminWebhookController::class, 'index']);
        $router->get('/admin/webhooks/add', [AdminWebhookController::class, 'add']);
        $router->post('/admin/webhooks', [AdminWebhookController::class, 'store']);
        $router->get('/admin/webhooks/edit/{id}', [AdminWebhookController::class, 'edit']);
        $router->post('/admin/webhooks/update/{id}', [AdminWebhookController::class, 'update']);
        $router->post('/admin/webhooks/delete/{id}', [AdminWebhookController::class, 'destroy']);
        $router->get('/admin/webhooks/deliveries', [AdminWebhookDeliveryController::class, 'index']);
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
