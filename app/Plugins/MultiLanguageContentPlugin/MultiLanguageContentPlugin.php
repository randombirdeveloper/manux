<?php

declare(strict_types=1);

namespace App\Plugins\MultiLanguageContentPlugin;

use App\Core\Container;
use App\Core\FileLoader;
use App\Http\Router;
use App\Plugins\ConfigurablePluginInterface;
use App\Plugins\PluginInterface;
use App\Plugins\MultiLanguageContentPlugin\Controllers\AdminMultiLanguageSettingsController;
use App\Plugins\MultiLanguageContentPlugin\Services\MultiLanguageContentService;
use App\View\Theme\ThemeHookEngine;

class MultiLanguageContentPlugin implements PluginInterface, ConfigurablePluginInterface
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
        $container->singleton(MultiLanguageContentService::class, function () {
            return new MultiLanguageContentService();
        });

        $container->singleton(AdminMultiLanguageSettingsController::class, function () {
            return new AdminMultiLanguageSettingsController();
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        ThemeHookEngine::getInstance()->addHook('category_form_name_tabs', function (mixed $category = null, mixed $isEdit = false): string {
            if (!self::$attached) {
                return '';
            }

            $context = is_array($category) && (isset($category['category']) || isset($category['isEdit']))
                ? $category
                : ['category' => $category, 'isEdit' => (bool)$isEdit];

            return FileLoader::capture('plugin.multi_lang.views.category_tabs', $context);
        });

        ThemeHookEngine::getInstance()->addHook('blog_editor_content_tabs', function (mixed $revision = null): string {
            if (!self::$attached) {
                return '';
            }

            $context = is_array($revision) && isset($revision['revision'])
                ? $revision
                : ['revision' => $revision];

            return FileLoader::capture('plugin.multi_lang.views.blog_tabs', $context);
        });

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
