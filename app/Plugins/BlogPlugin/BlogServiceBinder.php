<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin;

use App\Cache\HybridCacheManager;
use Framework\Contracts\Extension\RegistrationContext;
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

final class BlogServiceBinder
{
    public static function bind(RegistrationContext $container): void
    {
        self::bindRepositories($container);
        self::bindServices($container);
        self::bindControllers($container);
    }

    private static function bindRepositories(RegistrationContext $container): void
    {
        $container->singleton(BlogPostRepositoryInterface::class, function () use ($container) {
            $conn = $container->has(Connection::class) ? $container->get(Connection::class) : null;
            return new PdoBlogPostRepository($conn);
        });

        $container->singleton(BlogPostRevisionRepositoryInterface::class, function () use ($container) {
            $conn = $container->has(Connection::class) ? $container->get(Connection::class) : null;
            return new PdoBlogPostRevisionRepository($conn);
        });

        $container->singleton(BlogCategoryRepositoryInterface::class, function () use ($container) {
            $conn = $container->has(Connection::class) ? $container->get(Connection::class) : null;
            return new PdoBlogCategoryRepository($conn);
        });

        $container->singleton(BlogTagRepositoryInterface::class, function () use ($container) {
            $conn = $container->has(Connection::class) ? $container->get(Connection::class) : null;
            return new PdoBlogTagRepository($conn);
        });

        $container->singleton(BlogMediaRepositoryInterface::class, function () use ($container) {
            $conn = $container->has(Connection::class) ? $container->get(Connection::class) : null;
            return new PdoBlogMediaRepository($conn);
        });

        $container->singleton(BlogCommentRepositoryInterface::class, function () use ($container) {
            $conn = $container->has(Connection::class) ? $container->get(Connection::class) : null;
            return new PdoBlogCommentRepository($conn);
        });

        $container->singleton(BlogSlugHistoryRepositoryInterface::class, function () use ($container) {
            $conn = $container->has(Connection::class) ? $container->get(Connection::class) : null;
            return new PdoBlogSlugHistoryRepository($conn);
        });

        $container->singleton(BlogStatsRepositoryInterface::class, function () use ($container) {
            $conn = $container->has(Connection::class) ? $container->get(Connection::class) : null;
            return new PdoBlogStatsRepository($conn);
        });

        $container->singleton(BlogSettingsRepositoryInterface::class, function () use ($container) {
            $conn = $container->has(Connection::class) ? $container->get(Connection::class) : null;
            return new PdoBlogSettingsRepository($conn);
        });

        $container->singleton(BlogMediaStorage::class, function () {
            return new BlogMediaStorage();
        });
    }

    private static function bindServices(RegistrationContext $container): void
    {
        $container->singleton(BlogSlugService::class, function () use ($container) {
            return new BlogSlugService(
                $container->get(BlogPostRepositoryInterface::class),
                $container->get(BlogSlugHistoryRepositoryInterface::class)
            );
        });

        $container->singleton(BlogPostService::class, function () use ($container) {
            $dispatcher = $container->has(EventDispatcher::class) ? $container->get(EventDispatcher::class) : null;
            return new BlogPostService(
                $container->get(BlogPostRepositoryInterface::class),
                $container->get(BlogPostRevisionRepositoryInterface::class),
                $container->get(BlogSlugHistoryRepositoryInterface::class),
                $container->get(BlogSlugService::class),
                $dispatcher
            );
        });

        $container->singleton(BlogCategoryService::class, function () use ($container) {
            return new BlogCategoryService(
                $container->get(BlogCategoryRepositoryInterface::class),
                $container->get(BlogSlugService::class)
            );
        });

        $container->singleton(BlogTagService::class, function () use ($container) {
            return new BlogTagService(
                $container->get(BlogTagRepositoryInterface::class),
                $container->get(BlogSlugService::class)
            );
        });

        $container->singleton(BlogCommentService::class, function () use ($container) {
            $dispatcher = $container->has(EventDispatcher::class) ? $container->get(EventDispatcher::class) : null;
            return new BlogCommentService(
                $container->get(BlogCommentRepositoryInterface::class),
                $container->get(BlogPostRepositoryInterface::class),
                $dispatcher
            );
        });

        $container->singleton(BlogMediaService::class, function () use ($container) {
            return new BlogMediaService(
                $container->get(BlogMediaRepositoryInterface::class),
                $container->get(BlogMediaStorage::class)
            );
        });

        $container->singleton(BlogStatsService::class, function () use ($container) {
            return new BlogStatsService(
                $container->get(BlogStatsRepositoryInterface::class),
                $container->get(BlogPostRepositoryInterface::class),
                $container->get(BlogPostRevisionRepositoryInterface::class),
                $container->get(BlogCategoryRepositoryInterface::class),
                $container->get(BlogTagRepositoryInterface::class),
                $container->has(HybridCacheManager::class) ? $container->get(HybridCacheManager::class) : null
            );
        });

        $container->singleton(BlogSeoService::class, function () {
            return new BlogSeoService();
        });

        $container->singleton(BlogSettingsService::class, function () use ($container) {
            return new BlogSettingsService($container->get(BlogSettingsRepositoryInterface::class));
        });

        $container->singleton(BlogSliderComponent::class, function () use ($container) {
            return new BlogSliderComponent(
                $container->get(BlogStatsService::class),
                $container->get(BlogSettingsService::class)
            );
        });

        $container->singleton(MarkdownEditorFormatter::class, function () {
            return new MarkdownEditorFormatter();
        });

        $container->singleton(\App\Plugins\BlogPlugin\Infrastructure\Persistence\BlogFeedSourceAdapter::class, function () use ($container) {
            $em = $container->has(\App\Database\EntityManager::class) ? $container->get(\App\Database\EntityManager::class) : null;
            return new \App\Plugins\BlogPlugin\Infrastructure\Persistence\BlogFeedSourceAdapter($em);
        });

        if ($container->has(\App\Modules\Discovery\Application\Service\FeedSourceRegistry::class)) {
            $registry = $container->get(\App\Modules\Discovery\Application\Service\FeedSourceRegistry::class);
            $registry->register($container->get(\App\Plugins\BlogPlugin\Infrastructure\Persistence\BlogFeedSourceAdapter::class));
        }
    }

    private static function bindControllers(RegistrationContext $container): void
    {
        $container->singleton(BlogPublicController::class, function () use ($container) {
            $view = $container->has(TemplateEngine::class) ? $container->get(TemplateEngine::class) : new TemplateEngine();
            return new BlogPublicController(
                $container->get(BlogPostRepositoryInterface::class),
                $container->get(BlogPostRevisionRepositoryInterface::class),
                $container->get(BlogCategoryService::class),
                $container->get(BlogTagRepositoryInterface::class),
                $container->get(BlogCommentService::class),
                $container->get(BlogStatsService::class),
                $container->get(BlogSlugService::class),
                $container->get(BlogSeoService::class),
                $container->get(BlogSettingsService::class),
                $container->get(BlogMediaService::class),
                $view
            );
        });

        $container->singleton(BlogAuthorController::class, function () use ($container) {
            $view = $container->has(TemplateEngine::class) ? $container->get(TemplateEngine::class) : new TemplateEngine();
            return new BlogAuthorController(
                $container->get(BlogPostRepositoryInterface::class),
                $container->get(BlogPostRevisionRepositoryInterface::class),
                $container->get(BlogPostService::class),
                $container->get(BlogCategoryService::class),
                $container->get(BlogTagService::class),
                $container->get(BlogSettingsService::class),
                $container->get(BlogMediaService::class),
                $view,
                new \App\Plugins\BlogPlugin\HTTP\Controllers\BlogAuthorDataResolver()
            );
        });

        $container->singleton(AdminBlogController::class, function () use ($container) {
            $translator = $container->has(Translator::class) ? $container->get(Translator::class) : new Translator();
            $renderer = $container->has(TemplateEngine::class) ? $container->get(TemplateEngine::class) : new TemplateEngine();
            $responder = $container->has(AdminResponder::class) ? $container->get(AdminResponder::class) : new AdminResponder($renderer, $translator);

            return new AdminBlogController(
                $container->get(BlogPostRepositoryInterface::class),
                $container->get(BlogPostRevisionRepositoryInterface::class),
                $container->get(BlogPostService::class),
                $container->get(BlogCategoryService::class),
                $container->get(BlogTagService::class),
                $container->get(BlogCommentService::class),
                $container->get(BlogStatsService::class),
                $container->get(BlogSettingsService::class),
                $responder,
                $translator
            );
        });

        $container->singleton(BlogApiController::class, function () use ($container) {
            return new BlogApiController(
                $container->get(BlogPostService::class),
                $container->get(BlogPostRepositoryInterface::class),
                $container->get(BlogPostRevisionRepositoryInterface::class),
                $container->get(BlogTagService::class),
                $container->get(BlogCommentService::class),
                $container->get(BlogMediaService::class),
                $container->get(BlogSettingsService::class),
                $container->get(MarkdownEditorFormatter::class),
                new \App\Plugins\BlogPlugin\HTTP\Controllers\BlogAuthorDataResolver()
            );
        });
    }
}
