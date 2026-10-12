<?php

declare(strict_types=1);

namespace App\Plugins\RichEditorPlugin;

use App\Core\Container;
use App\Http\Controllers\Api\V1\RichEditorApiController;
use App\Http\Router;
use App\Plugins\PluginInterface;
use App\View\Theme\ThemeHookEngine;

class RichEditorPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.rich_editor.name');
    }

    public function getSlug(): string
    {
        return 'rich_editor';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.rich_editor.author');
    }

    public function getDescription(): string
    {
        return __('plugins.rich_editor.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(RichEditorApiController::class, function () {
            return new RichEditorApiController();
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        if (class_exists(\App\View\Theme\StyleLoader::class)) {
            \App\View\Theme\StyleLoader::getInstance()
                ->register('rich_editor_js', 'theme_asset:js/rich-editor.js', 'js', ['type' => 'module'], true)
                ->register('rich_editor_lazy_js', 'asset:js/rich-editor-lazy.js', 'js', ['defer' => 'defer'], true)
                ->register('rich_editor_css', 'theme_asset:css/rich-editor.css');
        }

        ThemeHookEngine::getInstance()->addHook('rich_editor_toolbar', function (): string {
            if (!self::$attached) {
                return '';
            }

            return '<span data-rich-editor-attached="true" class="hidden"></span>';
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

        $router->post('/api/v1/uploads', [RichEditorApiController::class, 'upload'], [\App\Http\Middlewares\ApiAuthMiddleware::class]);
        $router->get('/api/v1/users/mention-search', [RichEditorApiController::class, 'mentionSearch']);
        $router->post('/api/v1/markdown/preview', [RichEditorApiController::class, 'preview']);
        $router->get('/api/v1/emojis', [RichEditorApiController::class, 'emojis']);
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
