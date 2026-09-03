<?php

declare(strict_types=1);

namespace App\Plugins\PwaPlugin;

use App\Core\Container;
use App\Plugins\PluginInterface;

final class PwaPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.pwa.name');
    }

    public function getSlug(): string
    {
        return 'pwa';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.pwa.author');
    }

    public function getDescription(): string
    {
        return __('plugins.pwa.description');
    }

    public function register(Container $container): void
    {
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
