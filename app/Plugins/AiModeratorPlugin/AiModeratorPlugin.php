<?php

declare(strict_types=1);

namespace App\Plugins\AiModeratorPlugin;

use App\Application\Contracts\AiModeratorInterface;
use App\Core\Container;
use App\Http\Router;
use App\Infrastructure\Services\DefaultAiModerator;
use App\Moderation\Adapters\RuleBasedModeratorAdapter;
use App\Moderation\Services\QuarantineService;
use App\Plugins\AiModeratorPlugin\Controllers\AiModeratorApiController;
use App\Plugins\PluginInterface;

class AiModeratorPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.ai_moderator.name');
    }

    public function getSlug(): string
    {
        return 'ai_moderator';
    }

    public function getVersion(): string
    {
        return '2.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.ai_moderator.author');
    }

    public function getDescription(): string
    {
        return __('plugins.ai_moderator.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(RuleBasedModeratorAdapter::class, function () {
            return new RuleBasedModeratorAdapter();
        });

        $container->singleton(QuarantineService::class, function () {
            return new QuarantineService();
        });

        $container->singleton(AiModeratorInterface::class, DefaultAiModerator::class);

        $container->singleton(AiModeratorApiController::class, function () use ($container) {
            return new AiModeratorApiController(
                $container->get(RuleBasedModeratorAdapter::class),
                $container->get(QuarantineService::class),
                $container->get(AiModeratorInterface::class)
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

        $router->post('/api/v1/moderation/ai/check', [AiModeratorApiController::class, 'check']);
        $router->get('/api/v1/moderation/ai/quarantine', [AiModeratorApiController::class, 'quarantine']);
        $router->post('/api/v1/moderation/ai/quarantine/resolve', [AiModeratorApiController::class, 'resolveQuarantine']);
        $router->post('/api/v1/moderation/ai/feedback', [AiModeratorApiController::class, 'feedback']);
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
