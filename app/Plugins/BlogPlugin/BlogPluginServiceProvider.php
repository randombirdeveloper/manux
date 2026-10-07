<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin;

use Framework\Contracts\Extension\MigrationContributorInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use App\Core\Container;
use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use App\Core\Features\FeatureType;
use App\Core\I18n\TranslationSource;
use App\Core\Routing\RouteFileLoader;
use App\Core\Routing\RouteScope;
use App\Core\View\ViewSource;
use App\Database\Connection;
use App\Events\EventDispatcher;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Plugins\BlogPlugin\Application\Services\BlogCategoryService;
use App\Plugins\BlogPlugin\Application\Services\BlogCommentService;
use App\Plugins\BlogPlugin\Application\Services\BlogMediaService;
use App\Plugins\BlogPlugin\Application\Services\BlogPostService;
use App\Plugins\BlogPlugin\Application\Services\BlogSeoService;
use App\Plugins\BlogPlugin\Application\Services\BlogSettingsService;
use App\Plugins\BlogPlugin\Application\Services\BlogSlugService;
use App\Plugins\BlogPlugin\Application\Services\BlogStatsService;
use App\Plugins\BlogPlugin\Application\Services\BlogTagService;
use App\Plugins\BlogPlugin\Components\BlogSliderComponent;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCategoryRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCommentRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogMediaRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogSettingsRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogSlugHistoryRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogStatsRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogTagRepositoryInterface;
use App\Plugins\BlogPlugin\HTTP\Controllers\AdminBlogController;
use App\Plugins\BlogPlugin\HTTP\Controllers\BlogApiController;
use App\Plugins\BlogPlugin\HTTP\Controllers\BlogAuthorController;
use App\Plugins\BlogPlugin\HTTP\Controllers\BlogPublicController;
use App\Plugins\BlogPlugin\Infrastructure\Persistence\PdoBlogCategoryRepository;
use App\Plugins\BlogPlugin\Infrastructure\Persistence\PdoBlogCommentRepository;
use App\Plugins\BlogPlugin\Infrastructure\Persistence\PdoBlogMediaRepository;
use App\Plugins\BlogPlugin\Infrastructure\Persistence\PdoBlogPostRepository;
use App\Plugins\BlogPlugin\Infrastructure\Persistence\PdoBlogPostRevisionRepository;
use App\Plugins\BlogPlugin\Infrastructure\Persistence\PdoBlogSettingsRepository;
use App\Plugins\BlogPlugin\Infrastructure\Persistence\PdoBlogSlugHistoryRepository;
use App\Plugins\BlogPlugin\Infrastructure\Persistence\PdoBlogStatsRepository;
use App\Plugins\BlogPlugin\Infrastructure\Persistence\PdoBlogTagRepository;
use App\Plugins\BlogPlugin\Infrastructure\Storage\BlogMediaStorage;
use App\View\Editor\MarkdownEditorFormatter;
use App\View\TemplateEngine;
use Framework\Contracts\Extension\PermissionContributorInterface;

final class BlogPluginServiceProvider implements FeatureProviderInterface, MigrationContributorInterface, PermissionContributorInterface
{
    public function permissions(): iterable
    {
        return BlogPermission::cases();
    }

    public function migrations(): array
    {
        return [
            \App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration::class,
            \App\Plugins\BlogPlugin\Migrations\AddAiGeneratedColumnToBlogRevisionsMigration::class,
            \App\Plugins\BlogPlugin\Migrations\AddIsAnonymousColumnToBlogCommentsMigration::class,
        ];
    }
    public static function manifest(): FeatureManifest
    {
        return new FeatureManifest('blog', FeatureType::PLUGIN, self::class, 100);
    }

    public function register(RegistrationContext $context): void
    {
        BlogServiceBinder::bind($context);
    }

    public function routes(): array
    {
        $definitions = [];
        $webFile = \App\Core\Path::plugin('BlogPlugin', 'Infrastructure/Http/Routes/web.php');
        if (file_exists($webFile)) {
            $definitions = array_merge($definitions, RouteFileLoader::load($webFile, RouteScope::WEB, 'blog'));
        }

        $apiFile = \App\Core\Path::plugin('BlogPlugin', 'Infrastructure/Http/Routes/api.php');
        if (file_exists($apiFile)) {
            $definitions = array_merge($definitions, RouteFileLoader::load($apiFile, RouteScope::API, 'blog'));
        }

        return $definitions;
    }

    public function translations(): array
    {
        $sources = [];
        $locales = supported_locales();
        foreach ($locales as $locale) {
            $dir = \App\Core\Path::plugin('BlogPlugin', "Resources/lang/{$locale}");
            if (is_dir($dir)) {
                $files = glob($dir . '/*.php') ?: [];
                foreach ($files as $file) {
                    $group = pathinfo($file, PATHINFO_FILENAME);
                    $sources[] = new TranslationSource('blog', $locale, $group, [], $file);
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
        $viewDir = \App\Core\Path::plugin('BlogPlugin', 'Resources/views');
        if (is_dir($viewDir)) {
            return [
                new ViewSource('blog', 'plugin.blog', $viewDir, [
                    'frontend',
                    'author',
                    'admin',
                    'components',
                ]),
            ];
        }

        return [];
    }

    public function boot(RuntimeContext $context): void
    {
        $container = function_exists('app') ? app() : Container::getInstance();
        if ($container->has(\App\Modules\Discovery\Application\Service\FeedSourceRegistry::class)
            && $container->has(\App\Plugins\BlogPlugin\Infrastructure\Persistence\BlogFeedSourceAdapter::class)) {
            $registry = $container->get(\App\Modules\Discovery\Application\Service\FeedSourceRegistry::class);
            $registry->register($container->get(\App\Plugins\BlogPlugin\Infrastructure\Persistence\BlogFeedSourceAdapter::class));
        }
    }
}
