<?php

declare(strict_types=1);

namespace App\Plugins\SocialSharePlugin;

use App\Core\Container;
use App\Plugins\PluginInterface;
use App\Plugins\SocialSharePlugin\Services\SocialShareService;

class SocialSharePlugin implements PluginInterface
{
    private static bool $attached = true;

    public function getName(): string
    {
        return 'SocialSharePlugin';
    }

    public function getSlug(): string
    {
        return 'social_share';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return 'Manux Core Team';
    }

    public function getDescription(): string
    {
        return 'Provides multi-platform social sharing with customizable platform channels and interactive dropdowns.';
    }

    public function register(Container $container): void
    {
        $container->singleton(SocialShareService::class, function () {
            return new SocialShareService();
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

    public function attach(): void
    {
        self::$attached = true;
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public static function render(string $url, string $title): string
    {
        if (!self::$attached) {
            return '';
        }
        $service = function_exists('app') && app()->has(SocialShareService::class)
            ? app(SocialShareService::class)
            : new SocialShareService();

        return $service->renderDropdown($url, $title);
    }

    public function getMigrations(): array
    {
        return [];
    }
}
