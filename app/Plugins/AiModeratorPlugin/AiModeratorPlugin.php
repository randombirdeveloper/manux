<?php

declare(strict_types=1);

namespace App\Plugins\AiModeratorPlugin;

use App\Application\Contracts\AiModeratorInterface;
use App\Core\Container;
use App\Infrastructure\Services\DefaultAiModerator;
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
        return '1.0.0';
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
        $container->singleton(AiModeratorInterface::class, DefaultAiModerator::class);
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
