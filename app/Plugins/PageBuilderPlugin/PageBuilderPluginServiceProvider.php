<?php

declare(strict_types=1);

namespace App\Plugins\PageBuilderPlugin;

use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class PageBuilderPluginServiceProvider implements FeatureProviderInterface
{
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('page_builder', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\PageBuilderPlugin\Services\CustomPageRenderer::class, function () {
            return new \App\Plugins\PageBuilderPlugin\Services\CustomPageRenderer();
        });
        $context->singleton(\App\Plugins\PageBuilderPlugin\Controllers\AdminCustomPageController::class, function () {
            return new \App\Plugins\PageBuilderPlugin\Controllers\AdminCustomPageController();
        });
        $context->singleton(\App\Plugins\PageBuilderPlugin\Controllers\CustomPageWebController::class, function () {
            return new \App\Plugins\PageBuilderPlugin\Controllers\CustomPageWebController();
        });
    }

    public function boot(RuntimeContext $context): void
    {
        PageBuilderPlugin::setAttached(true);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('PageBuilderPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'page_builder'));

        $apiFile = \App\Core\Path::plugin('PageBuilderPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'page_builder'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('PageBuilderPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('page_builder', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('PageBuilderPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('page_builder', 'plugin.page_builder', $viewDir, [
  0 => 'admin/custom_pages/index',
  1 => 'admin/custom_pages/add',
  2 => 'admin/custom_pages/edit',
  3 => 'pages/show',
])];
        }

        return [];
    }
}
