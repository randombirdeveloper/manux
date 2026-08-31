<?php

declare(strict_types=1);

namespace App\Plugins\NewsletterPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\NewsletterPlugin\Controllers\AdminNewsletterController;
use App\Plugins\NewsletterPlugin\Controllers\NewsletterWebController;
use App\Plugins\NewsletterPlugin\Services\NewsletterDispatcher;
use App\Plugins\PluginInterface;

class NewsletterPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.newsletter.name');
    }

    public function getSlug(): string
    {
        return 'newsletter';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.newsletter.author');
    }

    public function getDescription(): string
    {
        return __('plugins.newsletter.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(NewsletterDispatcher::class, function () {
            return new NewsletterDispatcher();
        });
        $container->singleton(AdminNewsletterController::class, function () {
            return new AdminNewsletterController();
        });
        $container->singleton(NewsletterWebController::class, function () {
            return new NewsletterWebController();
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

        $router->get('/admin/newsletter', [AdminNewsletterController::class, 'index']);
        $router->post('/admin/newsletter/dispatch', [AdminNewsletterController::class, 'dispatch']);

        $router->post('/api/v1/newsletter/subscribe', [NewsletterWebController::class, 'subscribe']);
        $router->post('/api/v1/newsletter/unsubscribe/{token}', [NewsletterWebController::class, 'unsubscribe']);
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
