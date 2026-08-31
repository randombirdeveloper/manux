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

        ThemeHookEngine::getInstance()->addHook('rich_editor_toolbar', function (): string {
            if (!self::$attached) {
                return '';
            }

            $previewLabel = __('plugins.rich_editor.preview');
            $writeLabel = __('plugins.rich_editor.write');
            $uploadLabel = __('plugins.rich_editor.upload_image');
            $emojiLabel = __('plugins.rich_editor.emoji_picker');
            $boldLabel = __('plugins.rich_editor.bold');
            $italicLabel = __('plugins.rich_editor.italic');
            $linkLabel = __('plugins.rich_editor.link');
            $codeLabel = __('plugins.rich_editor.code');
            $quoteLabel = __('plugins.rich_editor.quote');

            return "<div class='rich-editor-toolbar flex items-center justify-between border-b border-slate-200 pb-2 mb-2'>
                <div class='flex items-center gap-1.5'>
                    <button type='button' class='btn btn-xs btn-outline' data-editor-action='bold' title='{$boldLabel}'><i class='fa-solid fa-bold'></i></button>
                    <button type='button' class='btn btn-xs btn-outline' data-editor-action='italic' title='{$italicLabel}'><i class='fa-solid fa-italic'></i></button>
                    <button type='button' class='btn btn-xs btn-outline' data-editor-action='link' title='{$linkLabel}'><i class='fa-solid fa-link'></i></button>
                    <button type='button' class='btn btn-xs btn-outline' data-editor-action='code' title='{$codeLabel}'><i class='fa-solid fa-code'></i></button>
                    <button type='button' class='btn btn-xs btn-outline' data-editor-action='quote' title='{$quoteLabel}'><i class='fa-solid fa-quote-left'></i></button>
                    <button type='button' class='btn btn-xs btn-outline' data-editor-action='image' title='{$uploadLabel}'><i class='fa-solid fa-image'></i></button>
                    <button type='button' class='btn btn-xs btn-outline' data-editor-action='emoji' title='{$emojiLabel}'><i class='fa-solid fa-face-smile'></i></button>
                </div>
                <div class='flex items-center gap-1'>
                    <button type='button' class='btn btn-xs btn-primary active' data-editor-tab='write'>{$writeLabel}</button>
                    <button type='button' class='btn btn-xs btn-ghost' data-editor-tab='preview'>{$previewLabel}</button>
                </div>
            </div>";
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

        $router->post('/api/v1/uploads', [RichEditorApiController::class, 'upload']);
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
