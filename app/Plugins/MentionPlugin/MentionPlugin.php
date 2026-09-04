<?php

declare(strict_types=1);

namespace App\Plugins\MentionPlugin;

use App\Core\Container;
use App\Events\Hook;
use App\Plugins\MentionPlugin\Services\MentionNotificationService;
use App\Plugins\PluginInterface;

class MentionPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.mention.name');
    }

    public function getSlug(): string
    {
        return 'mention';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.mention.author');
    }

    public function getDescription(): string
    {
        return __('plugins.mention.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(MentionNotificationService::class, function () use ($container) {
            $users = $container->has(\App\Domain\Repositories\UserRepositoryInterface::class)
                ? $container->get(\App\Domain\Repositories\UserRepositoryInterface::class)
                : null;
            return new MentionNotificationService($users);
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        $service = $container->has(MentionNotificationService::class)
            ? $container->get(MentionNotificationService::class)
            : new MentionNotificationService();

        Hook::addFilter('post.content.filter', function (string $content) use ($service): string {
            if (!self::$attached) {
                return $content;
            }
            return $service->renderMentions($content);
        }, 20);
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
