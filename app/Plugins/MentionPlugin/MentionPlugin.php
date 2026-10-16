<?php

declare(strict_types=1);

namespace App\Plugins\MentionPlugin;

use App\Core\Container;
use App\Events\Hook;
use App\Plugins\MentionPlugin\Services\MentionNotificationService;

class MentionPlugin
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
        (new MentionPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
        (new MentionPluginServiceProvider())->boot($container);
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
