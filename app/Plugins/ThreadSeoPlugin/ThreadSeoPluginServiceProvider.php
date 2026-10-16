<?php

declare(strict_types=1);

namespace App\Plugins\ThreadSeoPlugin;

use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;

final class ThreadSeoPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface
{
    public function migrations(): array
    {
        return [
            \App\Plugins\ThreadSeoPlugin\Migrations\CreateThreadSeoMetadataTable::class,
            \App\Plugins\ThreadSeoPlugin\Migrations\CreateCategorySeoMetadataTable::class,
        ];
    }

    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('thread_seo', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        $context->singleton(\App\Plugins\ThreadSeoPlugin\Services\ThreadSeoService::class, function () use ($context) {
            $conn = $context->has(\App\Database\Connection::class) ? $context->get(\App\Database\Connection::class) : null;
            return new \App\Plugins\ThreadSeoPlugin\Services\ThreadSeoService($conn);
        });

        $context->singleton(\App\Plugins\ThreadSeoPlugin\Services\CategorySeoService::class, function () use ($context) {
            $conn = $context->has(\App\Database\Connection::class) ? $context->get(\App\Database\Connection::class) : null;
            return new \App\Plugins\ThreadSeoPlugin\Services\CategorySeoService($conn);
        });

        $context->singleton(\App\Application\Admin\Categories\CategorySeoWriterInterface::class, function () use ($context) {
            return $context->get(\App\Plugins\ThreadSeoPlugin\Services\CategorySeoService::class);
        });
    }

    public function boot(RuntimeContext $context): void
    {
        ThreadSeoPlugin::setAttached(true);

        $threadService = $context->has(\App\Plugins\ThreadSeoPlugin\Services\ThreadSeoService::class)
            ? $context->get(\App\Plugins\ThreadSeoPlugin\Services\ThreadSeoService::class)
            : new \App\Plugins\ThreadSeoPlugin\Services\ThreadSeoService();

        $catService = $context->has(\App\Plugins\ThreadSeoPlugin\Services\CategorySeoService::class)
            ? $context->get(\App\Plugins\ThreadSeoPlugin\Services\CategorySeoService::class)
            : new \App\Plugins\ThreadSeoPlugin\Services\CategorySeoService();

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('thread_head_seo', function (mixed $thread = null) use ($threadService): string {
            if (!ThreadSeoPlugin::isAttached() || $thread === null) {
                return '';
            }
            $threadId = is_array($thread) ? (int)($thread['id'] ?? 0) : (is_object($thread) && isset($thread->id) ? (int)$thread->id : (int)$thread);
            if ($threadId <= 0) {
                return '';
            }
            return $threadService->renderHeadMeta($threadId);
        });

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('thread_form_seo', function (mixed $threadId = null) use ($threadService): string {
            if (!ThreadSeoPlugin::isAttached()) {
                return '';
            }
            $id = $threadId !== null ? (int)$threadId : null;
            return $threadService->renderFormFields($id);
        });

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('category_head_seo', function (mixed $category = null) use ($catService): string {
            if (!ThreadSeoPlugin::isAttached() || $category === null) {
                return '';
            }
            $catId = is_array($category) ? (int)($category['id'] ?? 0) : (is_object($category) && isset($category->id) ? (int)$category->id : (int)$category);
            if ($catId <= 0) {
                return '';
            }
            return $catService->renderHeadMeta($catId);
        });

        \App\View\Theme\ThemeHookEngine::getInstance()->addHook('category_form_seo', function (mixed $categoryId = null) use ($catService): string {
            if (!ThreadSeoPlugin::isAttached()) {
                return '';
            }
            $id = $categoryId !== null ? (int)$categoryId : null;
            return $catService->renderFormFields($id);
        });
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('ThreadSeoPlugin', 'Infrastructure/Http/Routes/web.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($webFile, RouteScope::WEB, 'thread_seo'));

        $apiFile = \App\Core\Path::plugin('ThreadSeoPlugin', 'Infrastructure/Http/Routes/api.php');
        $definitions = array_merge($definitions, \App\Core\Routing\RouteFileLoader::load($apiFile, RouteScope::API, 'thread_seo'));

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('ThreadSeoPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('thread_seo', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('ThreadSeoPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [new ViewSource('thread_seo', 'plugin.thread_seo', $viewDir, [
])];
        }

        return [];
    }
}
