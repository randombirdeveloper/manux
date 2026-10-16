<?php

declare(strict_types=1);

namespace App\Plugins\ThreadSeoPlugin;

use App\Application\Admin\Categories\CategorySeoWriterInterface;
use App\Core\Container;
use App\Plugins\ThreadSeoPlugin\Services\CategorySeoService;
use App\Plugins\ThreadSeoPlugin\Services\ThreadSeoService;
use App\View\Theme\ThemeHookEngine;

class ThreadSeoPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.thread_seo.name');
    }

    public function getSlug(): string
    {
        return 'thread_seo';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.thread_seo.author');
    }

    public function getDescription(): string
    {
        return __('plugins.thread_seo.description');
    }

    public function register(Container $container): void
    {
        (new ThreadSeoPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
        (new ThreadSeoPluginServiceProvider())->boot($container);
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
        return (new ThreadSeoPluginServiceProvider())->migrations();
    }
}
