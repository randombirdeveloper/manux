<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Application\Contracts\ContentAccessConstraintInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Auth\RbacEngine;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Modules\Discovery\Application\Port\FeedQueryPortInterface;
use App\Modules\Discovery\Application\Port\OmniSearchQueryPortInterface;
use App\Modules\Discovery\Application\Service\DiscoveryFeedQueryService;
use App\Modules\Discovery\Application\Service\FeedCandidateInterleaver;
use App\Modules\Discovery\Application\Service\FeedCardPresenter;
use App\Modules\Discovery\Application\Service\FeedContentHydrator;
use App\Modules\Discovery\Application\Service\FeedCursorService;
use App\Modules\Discovery\Application\Service\FeedExcerptService;
use App\Modules\Discovery\Application\Service\FeedPreferenceService;
use App\Modules\Discovery\Application\Service\FeedScoringEngine;
use App\Modules\Discovery\Application\Service\FeedSessionItemGenerator;
use App\Modules\Discovery\Application\Service\FeedSessionManager;
use App\Modules\Discovery\Application\Service\FeedSourceRegistry;
use App\Modules\Discovery\Application\Service\FeedTopicFeatureIndexer;
use App\Modules\Discovery\Application\Service\UnifiedSearchService;
use App\Modules\Discovery\Domain\Repository\ActivityItemRepositoryInterface;
use App\Modules\Discovery\Infrastructure\Persistence\ForumFeedSource;
use Framework\Contracts\Extension\RegistrationContext;

final class DiscoveryRepositoryRegistrar
{
    public static function register(RegistrationContext $context): void
    {
        $context->singleton(ActivityItemRepositoryInterface::class, function () use ($context) {
            return new DatabaseActivityItemRepository($context->get(EntityStoreInterface::class));
        });
        $context->singleton(FeedQueryPortInterface::class, function () use ($context) {
            return new DatabaseFeedQueryPort($context->get(Connection::class));
        });
        $context->singleton(OmniSearchQueryPortInterface::class, function () use ($context) {
            $connection = $context->has(Connection::class) ? $context->get(Connection::class) : null;
            return new DatabaseOmniSearchQueryPort($connection);
        });
        $context->singleton(UnifiedSearchService::class, function () use ($context) {
            return new UnifiedSearchService($context->get(OmniSearchQueryPortInterface::class));
        });
        $context->singleton(FeedSourceRegistry::class, function () use ($context) {
            $registry = new FeedSourceRegistry();
            $registry->register($context->get(ForumFeedSource::class));
            return $registry;
        });
        $context->singleton(ForumFeedSource::class, function () use ($context) {
            $em = ($context instanceof \App\Core\Container && !$context->hasBindingOrInstance(EntityStoreInterface::class) && $context->hasBindingOrInstance(EntityManager::class))
                ? $context->get(EntityManager::class)
                : null;
            return new ForumFeedSource($em);
        });
        $context->singleton(FeedCandidateInterleaver::class, function () {
            return new FeedCandidateInterleaver();
        });
        $context->singleton(FeedPreferenceService::class, function () use ($context) {
            $em = $context->has(EntityManager::class) ? $context->get(EntityManager::class) : null;
            return new FeedPreferenceService($em);
        });
        $context->singleton(FeedCursorService::class, function () {
            return new FeedCursorService();
        });
        $context->singleton(FeedScoringEngine::class, function () {
            return new FeedScoringEngine();
        });
        $context->singleton(FeedSessionItemGenerator::class, function () use ($context) {
            $interleaver = $context->has(FeedCandidateInterleaver::class) ? $context->get(FeedCandidateInterleaver::class) : null;
            $sourceRegistry = $context->has(FeedSourceRegistry::class) ? $context->get(FeedSourceRegistry::class) : null;
            return new FeedSessionItemGenerator($interleaver, $sourceRegistry);
        });
        $context->singleton(FeedSessionManager::class, function () use ($context) {
            $em = $context->has(EntityManager::class) ? $context->get(EntityManager::class) : null;
            $scoringEngine = $context->has(FeedScoringEngine::class) ? $context->get(FeedScoringEngine::class) : null;
            $preferenceService = $context->has(FeedPreferenceService::class) ? $context->get(FeedPreferenceService::class) : null;
            $itemGenerator = $context->has(FeedSessionItemGenerator::class) ? $context->get(FeedSessionItemGenerator::class) : null;
            $cursorService = $context->has(FeedCursorService::class) ? $context->get(FeedCursorService::class) : null;
            return new FeedSessionManager($em, $scoringEngine, $preferenceService, $itemGenerator, $cursorService);
        });
        $context->singleton(FeedExcerptService::class, function () {
            return new FeedExcerptService();
        });
        $context->singleton(FeedCardPresenter::class, function () {
            return new FeedCardPresenter();
        });
        $context->singleton(FeedTopicFeatureIndexer::class, function () use ($context) {
            $em = $context->has(EntityManager::class) ? $context->get(EntityManager::class) : null;
            $excerpt = $context->has(FeedExcerptService::class) ? $context->get(FeedExcerptService::class) : null;
            return new FeedTopicFeatureIndexer($em, $excerpt);
        });
        $context->singleton(FeedContentHydrator::class, function () use ($context) {
            $presenter = $context->has(FeedCardPresenter::class) ? $context->get(FeedCardPresenter::class) : null;
            $access = $context->has(ContentAccessConstraintInterface::class) ? $context->get(ContentAccessConstraintInterface::class) : null;
            $sessionManager = $context->has(FeedSessionManager::class) ? $context->get(FeedSessionManager::class) : null;
            return new FeedContentHydrator($presenter, $access, $sessionManager);
        });
        $context->singleton(DiscoveryFeedQueryService::class, function () use ($context) {
            $em = $context->has(EntityManager::class) ? $context->get(EntityManager::class) : null;
            $sessionManager = $context->has(FeedSessionManager::class) ? $context->get(FeedSessionManager::class) : null;
            $excerpt = $context->has(FeedExcerptService::class) ? $context->get(FeedExcerptService::class) : null;
            $rbac = $context->has(RbacEngine::class) ? $context->get(RbacEngine::class) : null;
            $access = $context->has(ContentAccessConstraintInterface::class) ? $context->get(ContentAccessConstraintInterface::class) : null;
            $indexer = $context->has(FeedTopicFeatureIndexer::class) ? $context->get(FeedTopicFeatureIndexer::class) : null;
            $presenter = $context->has(FeedCardPresenter::class) ? $context->get(FeedCardPresenter::class) : null;
            $hydrator = $context->has(FeedContentHydrator::class) ? $context->get(FeedContentHydrator::class) : null;
            return new DiscoveryFeedQueryService($em, $sessionManager, $excerpt, $rbac, $access, $indexer, $presenter, $hydrator);
        });
    }
}
