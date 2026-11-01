<?php

declare(strict_types=1);

namespace App\Modules\Forum\Infrastructure\Persistence;

use App\Application\Contracts\CategoryCountQueryInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollOptionRepository;
use App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerTagRepository;
use App\Infrastructure\Persistence\EntityManagerThreadPrefixRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Modules\Forum\Domain\Repository\CategoryAccessRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategorySlugAliasRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRevisionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadTagRepositoryInterface;
use App\Modules\Forum\Domain\Repository\TopicDraftRepositoryInterface;
use App\Application\Admin\Categories\CategoryImageUploaderInterface;
use App\Application\Admin\Categories\CategorySeoWriterInterface;
use App\Infrastructure\Services\LocalCategoryImageUploader;
use App\Infrastructure\Services\NullCategorySeoWriter;
use App\Infrastructure\Persistence\EntityManagerThreadRedirectRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRatingRepository;
use App\Modules\Forum\Domain\Repository\ThreadRedirectRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRatingRepositoryInterface;
use Framework\Contracts\Extension\RegistrationContext;

final class ForumRepositoryRegistrar
{
    public static function register(RegistrationContext $context): void
    {
        $context->singleton(CategoryImageUploaderInterface::class, function () {
            return new LocalCategoryImageUploader();
        });

        $context->singleton(CategorySeoWriterInterface::class, function () {
            return new NullCategorySeoWriter();
        });
        $context->singleton(ThreadRepositoryInterface::class, function () use ($context) {
            return new EntityManagerThreadRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(CategoryRepositoryInterface::class, function () use ($context) {
            return new EntityManagerCategoryRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(CategoryCountQueryInterface::class, function () use ($context) {
            return new DatabaseCategoryCountQuery($context->get(Connection::class));
        });

        $context->singleton(PollRepositoryInterface::class, function () use ($context) {
            return new EntityManagerPollRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(PollOptionRepositoryInterface::class, function () use ($context) {
            return new EntityManagerPollOptionRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(CategoryAccessRepositoryInterface::class, function () use ($context) {
            return new DatabaseCategoryAccessRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(PostRevisionRepositoryInterface::class, function () use ($context) {
            return new DatabasePostRevisionRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(ThreadTagRepositoryInterface::class, function () use ($context) {
            return new DatabaseThreadTagRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(TagRepositoryInterface::class, function () use ($context) {
            return new EntityManagerTagRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(ThreadPrefixRepositoryInterface::class, function () use ($context) {
            return new EntityManagerThreadPrefixRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(PostRepositoryInterface::class, function () use ($context) {
            return new EntityManagerPostRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(TopicDraftRepositoryInterface::class, function () use ($context) {
            return new DatabaseTopicDraftRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(CategorySlugAliasRepositoryInterface::class, function () use ($context) {
            return new DatabaseCategorySlugAliasRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(ThreadRedirectRepositoryInterface::class, function () use ($context) {
            return new EntityManagerThreadRedirectRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(ThreadRatingRepositoryInterface::class, function () use ($context) {
            return new EntityManagerThreadRatingRepository($context->get(EntityStoreInterface::class));
        });

        $context->singleton(\App\Modules\Forum\Application\Service\ThreadDenormalizationService::class, function () use ($context) {
            return new \App\Modules\Forum\Application\Service\ThreadDenormalizationService(
                $context->has(ThreadRepositoryInterface::class) ? $context->get(ThreadRepositoryInterface::class) : null,
                $context->has(PostRepositoryInterface::class) ? $context->get(PostRepositoryInterface::class) : null,
                $context->get(CategoryRepositoryInterface::class),
                $context->get(EntityStoreInterface::class)
            );
        });

        $context->singleton(\App\Modules\Forum\Application\Port\ThreadDenormalizationPortInterface::class, function () use ($context) {
            return $context->get(\App\Modules\Forum\Application\Service\ThreadDenormalizationService::class);
        });

        $context->singleton(\App\Modules\Forum\Application\Service\ForumNodeTypeService::class, function () use ($context) {
            return new \App\Modules\Forum\Application\Service\ForumNodeTypeService($context->get(EntityStoreInterface::class));
        });

        $context->singleton(\App\Modules\Forum\Application\Service\ThreadTypeAndFieldService::class, function () use ($context) {
            return new \App\Modules\Forum\Application\Service\ThreadTypeAndFieldService(
                $context->has(ThreadRepositoryInterface::class) ? $context->get(ThreadRepositoryInterface::class) : null,
                $context->has(PostRepositoryInterface::class) ? $context->get(PostRepositoryInterface::class) : null,
                $context->get(EntityStoreInterface::class)
            );
        });

        $context->singleton(\App\Modules\Forum\Application\Service\ReadMarkingService::class, function () use ($context) {
            return new \App\Modules\Forum\Application\Service\ReadMarkingService($context->get(EntityStoreInterface::class));
        });

        $context->singleton(\App\Modules\Forum\Application\Service\ThreadViewBufferService::class, function () use ($context) {
            return new \App\Modules\Forum\Application\Service\ThreadViewBufferService(
                $context->has(ThreadRepositoryInterface::class) ? $context->get(ThreadRepositoryInterface::class) : null,
                $context->get(EntityStoreInterface::class)
            );
        });

        $context->singleton(\App\Modules\Forum\Application\Service\UrlUnfurlService::class, function () use ($context) {
            return new \App\Modules\Forum\Application\Service\UrlUnfurlService($context->get(EntityStoreInterface::class));
        });

        $context->singleton(\App\Modules\Forum\Application\Service\MultiQuoteService::class, function () {
            return new \App\Modules\Forum\Application\Service\MultiQuoteService();
        });

        $context->singleton(\App\Domain\Repositories\ReadPositionRepositoryInterface::class, function () use ($context) {
            return new \App\Infrastructure\Persistence\EntityManagerReadPositionRepository(
                $context->has(EntityStoreInterface::class) ? $context->get(EntityStoreInterface::class) : null
            );
        });

        $context->singleton(\App\Domain\Repositories\CategoryModeratorRepositoryInterface::class, function () use ($context) {
            return new \App\Infrastructure\Persistence\EntityManagerCategoryModeratorRepository(
                $context->has(EntityStoreInterface::class) ? $context->get(EntityStoreInterface::class) : null
            );
        });

        $context->singleton(\App\Domain\Repositories\BookmarkRepositoryInterface::class, function () use ($context) {
            return new \App\Infrastructure\Persistence\EntityManagerBookmarkRepository(
                $context->has(EntityStoreInterface::class) ? $context->get(EntityStoreInterface::class) : null
            );
        });

        $context->singleton(\App\Domain\Repositories\SubscriptionRepositoryInterface::class, function () use ($context) {
            return new \App\Infrastructure\Persistence\EntityManagerSubscriptionRepository(
                $context->has(EntityStoreInterface::class) ? $context->get(EntityStoreInterface::class) : null
            );
        });
    }
}
