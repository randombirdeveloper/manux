<?php

declare(strict_types=1);

namespace App\Plugins\SocialSharePlugin;

use App\Core\Container;
use App\Plugins\SocialSharePlugin\Services\SocialShareService;

class SocialSharePlugin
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
        (new SocialSharePluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        (new SocialSharePluginServiceProvider())->boot($container);
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
        $themeHooks = \App\View\Theme\ThemeHookEngine::getInstance();
        $themeHooks->removeByOwner('social_share');
        if ($attached) {
            $themeHooks->addHook('thread_share_dropdown', static function (string $url = '', string $title = ''): string {
                return self::render($url, $title);
            }, 10, 'social_share');
        }
    }

    public function detach(): void
    {
        self::setAttached(false);
    }

    public function attach(): void
    {
        self::setAttached(true);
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
