<?php

declare(strict_types=1);

namespace App\Plugins\LiveInteractionsPlugin;

use App\Core\Container;
use App\Plugins\LiveInteractionsPlugin\Controllers\LiveInteractionsController;
use App\Plugins\PluginInterface;
use App\Realtime\BroadcastManager;
use App\Realtime\MercureTopicRegistry;

final class LiveInteractionsPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.live_interactions.name');
    }

    public function getSlug(): string
    {
        return 'live_interactions';
    }

    public function getVersion(): string
    {
        return '2.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.live_interactions.author');
    }

    public function getDescription(): string
    {
        return __('plugins.live_interactions.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(MercureTopicRegistry::class, function () {
            $baseUrl = (string)($_ENV['APP_URL'] ?? 'http://localhost:8080');
            return new MercureTopicRegistry($baseUrl);
        });
        $container->singleton(LiveInteractionsController::class, function () use ($container) {
            return new LiveInteractionsController(
                $container->get(BroadcastManager::class),
                $container->get(MercureTopicRegistry::class)
            );
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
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
