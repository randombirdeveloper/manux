<?php

declare(strict_types=1);

namespace App\Plugins\MultiLanguageContentPlugin;

use App\Core\Container;
use App\Core\FileLoader;
use App\Http\Router;
use App\Plugins\MultiLanguageContentPlugin\Controllers\AdminMultiLanguageSettingsController;
use App\Plugins\MultiLanguageContentPlugin\Services\MultiLanguageContentService;
use App\View\Theme\ThemeHookEngine;

class MultiLanguageContentPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.multi_lang_content.name');
    }

    public function getSlug(): string
    {
        return 'multi_lang_content';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.multi_lang_content.author');
    }

    public function getDescription(): string
    {
        return __('plugins.multi_lang_content.description');
    }

    public function getSettingsRouteName(): string
    {
        return 'admin.plugins.multi_lang.settings';
    }

    public function register(Container $container): void
    {
        (new MultiLanguageContentPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        (new MultiLanguageContentPluginServiceProvider())->boot($container);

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

        $router->get('/admin/plugins/multi-language/settings', [AdminMultiLanguageSettingsController::class, 'index'], [], 'admin.plugins.multi_lang.settings');
        $router->post('/admin/plugins/multi-language/settings', [AdminMultiLanguageSettingsController::class, 'update'], [], 'admin.plugins.multi_lang.update');
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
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

    public function getMigrations(): array
    {
        return [];
    }
}
