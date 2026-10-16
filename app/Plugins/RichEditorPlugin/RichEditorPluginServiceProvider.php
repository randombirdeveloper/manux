<?php

declare(strict_types=1);

namespace App\Plugins\RichEditorPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class RichEditorPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('rich_editor', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Http\Controllers\Api\V1\RichEditorApiController::class, function () {
            return new \App\Http\Controllers\Api\V1\RichEditorApiController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        RichEditorPlugin::setAttached(true);

        if (class_exists(\App\View\Theme\StyleLoader::class)) {
            \App\View\Theme\StyleLoader::getInstance()
                ->register('rich_editor_js', 'theme_asset:js/rich-editor.js', 'js', ['type' => 'module'], true)
                ->register('rich_editor_lazy_js', 'asset:js/rich-editor-lazy.js', 'js', ['defer' => 'defer'], true)
                ->register('rich_editor_css', 'theme_asset:css/rich-editor.css');
        }

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('rich_editor_toolbar', function (): string {
            if (!RichEditorPlugin::isAttached()) {
                return '';
            }

            return '<span data-rich-editor-attached="true" class="hidden"></span>';
        });
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('RichEditorPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'rich_editor'));

        $apiFile = \App\Core\Path::plugin('RichEditorPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'rich_editor'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('RichEditorPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('rich_editor', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('RichEditorPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('rich_editor', 'plugin.rich_editor', $viewDir, [
])];
        }

        return [];
    }
}
