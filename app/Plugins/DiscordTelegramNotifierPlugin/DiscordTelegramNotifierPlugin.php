<?php

declare(strict_types=1);

namespace App\Plugins\DiscordTelegramNotifierPlugin;

use App\Application\Contracts\ChatbotNotifierInterface;
use App\Core\Container;
use App\Http\Controllers\Admin\AdminBotNotificationController;
use App\Http\Router;
use App\Infrastructure\Services\DefaultChatbotNotifier;

class DiscordTelegramNotifierPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.bot_notifier.name');
    }

    public function getSlug(): string
    {
        return 'bot_notifier';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.bot_notifier.author');
    }

    public function getDescription(): string
    {
        return __('plugins.bot_notifier.description');
    }

    public function register(Container $container): void
    {
        (new DiscordTelegramNotifierPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        (new DiscordTelegramNotifierPluginServiceProvider())->boot($container);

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

        $router->get('/admin/bot-notifications', [AdminBotNotificationController::class, 'index']);
        $router->post('/admin/bot-notifications/save', [AdminBotNotificationController::class, 'save']);
        $router->post('/admin/bot-notifications/test', [AdminBotNotificationController::class, 'testSend']);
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
