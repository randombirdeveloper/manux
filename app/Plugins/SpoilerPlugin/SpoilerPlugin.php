<?php

declare(strict_types=1);

namespace App\Plugins\SpoilerPlugin;

use App\Core\Container;
use App\Core\FileLoader;
use App\Events\Hook;
use App\Plugins\PluginInterface;
use App\Plugins\Ports\MediaCatalogPort;
use App\Plugins\Ports\UserProgressPort;
use App\Plugins\SpoilerPlugin\Services\SpoilerParser;
use App\View\ShortcodeEngine;
use App\View\Theme\ThemeHookEngine;

class SpoilerPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.spoiler.name');
    }

    public function getSlug(): string
    {
        return 'spoiler';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.spoiler.author');
    }

    public function getDescription(): string
    {
        return __('plugins.spoiler.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(SpoilerParser::class, function () use ($container) {
            $progress = $container->has(UserProgressPort::class) ? $container->get(UserProgressPort::class) : null;
            $catalog = $container->has(MediaCatalogPort::class) ? $container->get(MediaCatalogPort::class) : null;
            return new SpoilerParser($progress, $catalog);
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        $parser = $container->has(SpoilerParser::class)
            ? $container->get(SpoilerParser::class)
            : new SpoilerParser();

        ThemeHookEngine::getInstance()->addHook('threads_editor_toolbar', function (): string {
            if (!self::$attached) {
                return '';
            }

            return FileLoader::capture('plugin.spoiler.views.toolbar_button');
        });

        ThemeHookEngine::getInstance()->addHook('spoiler_assets', function (): string {
            if (!self::$attached) {
                return '';
            }

            return '<link rel="stylesheet" href="/plugins/spoiler/spoiler.css">' . "\n"
                . '<script src="/plugins/spoiler/spoiler.js" defer></script>';
        });

        ThemeHookEngine::getInstance()->addHook('thread_detail_head', function (): string {
            if (!self::$attached) {
                return '';
            }

            \App\View\Theme\StyleLoader::getInstance()->enqueue('spoiler_css')->enqueue('spoiler_js');
            return '';
        });

        Hook::addFilter('post.content.filter', function (string $content, array $context = []) use ($parser): string {
            if (!self::$attached) {
                return $parser->stripSpoilers($content);
            }

            $userId = isset($context['user_id']) ? (int)$context['user_id'] : (isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null);
            return $parser->parse($content, $userId, $context);
        });

        if (class_exists(ShortcodeEngine::class)) {
            ShortcodeEngine::register('spoiler', function (array $params, string $content = '') use ($parser): string {
                if (!self::$attached) {
                    return $parser->renderMaskedPlaceholder();
                }

                $type = $params['type'] ?? 'collapse';
                if ($type === 'blur') {
                    return $parser->renderBlurWidget($content, $params);
                }

                $title = $params['title'] ?? '';
                return $parser->renderCollapseWidget($content, $title, $params);
            });
        }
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
