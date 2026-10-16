<?php

declare(strict_types=1);

namespace App\Plugins\SpoilerPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Path;
use App\Core\View\ViewSource;

final class SpoilerPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('spoiler', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\SpoilerPlugin\Services\SpoilerParser::class, function () use ($context) {
            $progress = $context->has(\App\Plugins\Ports\UserProgressPort::class) ? $context->get(\App\Plugins\Ports\UserProgressPort::class) : null;
            $catalog = $context->has(\App\Plugins\Ports\MediaCatalogPort::class) ? $context->get(\App\Plugins\Ports\MediaCatalogPort::class) : null;
            return new \App\Plugins\SpoilerPlugin\Services\SpoilerParser($progress, $catalog);
        });
    }

    public function boot(RuntimeContext $context): void
    {
        SpoilerPlugin::setAttached(true);

        $parser = $context->has(\App\Plugins\SpoilerPlugin\Services\SpoilerParser::class)
            ? $context->get(\App\Plugins\SpoilerPlugin\Services\SpoilerParser::class)
            : new \App\Plugins\SpoilerPlugin\Services\SpoilerParser();

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('threads_editor_toolbar', function (): string {
            if (!SpoilerPlugin::isAttached()) {
                return '';
            }

            return \App\Core\FileLoader::capture('plugin.spoiler.views.toolbar_button');
        });

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('spoiler_assets', function (): string {
            if (!SpoilerPlugin::isAttached()) {
                return '';
            }

            return '<link rel="stylesheet" href="/plugins/spoiler/spoiler.css">' . "\n"
                . '<script src="/plugins/spoiler/spoiler.js" defer></script>';
        });

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('thread_detail_head', function (): string {
            if (!SpoilerPlugin::isAttached()) {
                return '';
            }

            \App\View\Theme\StyleLoader::getInstance()->enqueue('spoiler_css')->enqueue('spoiler_js');
            return '';
        });

        \App\Events\Hook::addFilter('post.content.filter', function (string $content, array $ctx = []) use ($parser): string {
            if (!SpoilerPlugin::isAttached()) {
                return $parser->stripSpoilers($content);
            }

            $userId = isset($ctx['user_id']) ? (int)$ctx['user_id'] : (isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null);
            return $parser->parse($content, $userId, $ctx);
        });

        if (class_exists(\App\View\ShortcodeEngine::class)) {
            \App\View\ShortcodeEngine::register('spoiler', function (array $params, string $content = '') use ($parser): string {
                if (!SpoilerPlugin::isAttached()) {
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

    public function routes(): array
    {
        return [];
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = Path::plugin('SpoilerPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('spoiler', $locale, $group, [], $file);
                }
            }
        }

        return $sources;
    }

    public function middlewares(): array
    {
        return [];
    }

    public function views(): array
    {
        $viewDir = Path::plugin('SpoilerPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('spoiler', 'plugin.spoiler', $viewDir, [])];
        }

        return [];
    }
}
