<?php

declare(strict_types=1);

namespace App\Plugins\SpaNavigationPlugin;

use App\Core\Container;
use App\Http\Router;
use App\Plugins\PluginInterface;
use App\View\Theme\ThemeHookEngine;

class SpaNavigationPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.spa_navigation.name');
    }

    public function getSlug(): string
    {
        return 'spa_navigation';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.spa_navigation.author');
    }

    public function getDescription(): string
    {
        return __('plugins.spa_navigation.description');
    }

    public function register(Container $container): void
    {
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        ThemeHookEngine::getInstance()->addHook('spa_scripts', function (): string {
            if (!self::$attached) {
                return '';
            }

            $source = htmlspecialchars(asset('js/spa-navigation.js'), ENT_QUOTES, 'UTF-8');
            $integrity = htmlspecialchars(asset_integrity('js/spa-navigation.js'), ENT_QUOTES, 'UTF-8');

            return "<script src='{$source}' integrity='{$integrity}' crossorigin='anonymous' data-spa-engine='turbo-drive'></script>";
        });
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
