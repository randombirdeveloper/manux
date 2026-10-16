<?php

declare(strict_types=1);

namespace App\Plugins\MultiLanguageContentPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Path;
use App\Core\Routing\RouteFileLoader;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class MultiLanguageContentPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('multi_lang_content', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\MultiLanguageContentPlugin\Services\MultiLanguageContentService::class, function () {
            return new \App\Plugins\MultiLanguageContentPlugin\Services\MultiLanguageContentService();
        });

        $context->singleton(\App\Plugins\MultiLanguageContentPlugin\Controllers\AdminMultiLanguageSettingsController::class, function () {
            return new \App\Plugins\MultiLanguageContentPlugin\Controllers\AdminMultiLanguageSettingsController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        MultiLanguageContentPlugin::setAttached(true);

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('category_form_name_tabs', function (mixed $category = null, mixed $isEdit = false): string {
            if (!MultiLanguageContentPlugin::isAttached()) {
                return '';
            }

            $ctx = is_array($category) && (isset($category['category']) || isset($category['isEdit']))
                ? $category
                : ['category' => $category, 'isEdit' => (bool)$isEdit];

            return \App\Core\FileLoader::capture('plugin.multi_lang.views.category_tabs', $ctx);
        });

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('blog_editor_content_tabs', function (mixed $revision = null): string {
            if (!MultiLanguageContentPlugin::isAttached()) {
                return '';
            }

            $ctx = is_array($revision) && isset($revision['revision'])
                ? $revision
                : ['revision' => $revision];

            return \App\Core\FileLoader::capture('plugin.multi_lang.views.blog_tabs', $ctx);
        });
    }

    public function routes(): array
    {
        return RouteFileLoader::load(
            Path::plugin('MultiLanguageContentPlugin', 'Infrastructure/Http/Routes/web.php'),
            RouteScope::WEB,
            'multi_lang_content'
        );
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = Path::plugin('MultiLanguageContentPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('multi_lang_content', $locale, $group, [], $file);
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
        $viewDir = Path::plugin('MultiLanguageContentPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('multi_lang_content', 'plugin.multi_lang_content', $viewDir, [])];
        }

        return [];
    }
}
