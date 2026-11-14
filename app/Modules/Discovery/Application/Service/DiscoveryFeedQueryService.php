<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Auth\RbacEngine;
use App\Application\Contracts\ContentAccessConstraintInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Exceptions\ForbiddenException;
use App\Exceptions\HttpException;
use App\Modules\Discovery\Domain\Enums\FeedSortMode;
use App\Modules\Discovery\Domain\Enums\FeedSourceType;

class DiscoveryFeedQueryService
{
    private EntityStoreInterface $em;
    private FeedSessionManager $sessionManager;
    private FeedTopicFeatureIndexer $indexer;
    private FeedCardPresenter $cardPresenter;
    private ?RbacEngine $rbac;
    private ?ContentAccessConstraintInterface $contentAccess;
    private FeedContentHydrator $hydrator;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?FeedSessionManager $sessionManager = null,
        ?FeedExcerptService $excerptService = null,
        ?RbacEngine $rbac = null,
        ?ContentAccessConstraintInterface $contentAccess = null,
        ?FeedTopicFeatureIndexer $indexer = null,
        ?FeedCardPresenter $cardPresenter = null,
        ?FeedContentHydrator $hydrator = null
    ) {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->sessionManager = $sessionManager ?? new FeedSessionManager($this->em);
        $this->indexer = $indexer ?? new FeedTopicFeatureIndexer($this->em, $excerptService);
        $this->cardPresenter = $cardPresenter ?? new FeedCardPresenter();
        $this->rbac = $rbac ?? (function_exists('app') && app()->has(RbacEngine::class)
            ? app(RbacEngine::class)
            : null);
        $this->contentAccess = $contentAccess ?? (function_exists('app') && app()->has(ContentAccessConstraintInterface::class)
            ? app(ContentAccessConstraintInterface::class)
            : null);
        $this->hydrator = $hydrator ?? new FeedContentHydrator($this->cardPresenter, $this->contentAccess, $this->sessionManager);
    }

    public function checkAccess(int $userId, int $userRoleId): bool
    {
        if ($this->rbac === null) {
            return true;
        }

        return $this->rbac->roleHasPermission($userRoleId, \App\Domain\Enums\SystemCapability::FEED_DISCOVER_VIEW);
    }

    public function getFeed(
        string $tenantId,
        int $userId,
        int $userRoleId,
        ?string $cursor = null,
        int $limit = 20,
        ?string $sessionId = null,
        ?int $sessionOwnerId = null,
        string $source = FeedSourceType::ALL->value,
        string $sort = FeedSortMode::FOR_YOU->value
    ): array {
        if (!$this->checkAccess($userId, $userRoleId)) {
            throw new ForbiddenException((string)(function_exists('__') ? __('feeds.unauthorized_view') : 'feeds.unauthorized_view'));
        }

        $resolvedSource = FeedSourceType::tryFromValue($source);
        $source = $resolvedSource !== null ? $resolvedSource->value : $source;
        $sort = FeedSortMode::fromOrDefault($sort)->value;
        $limit = max(1, min(40, $limit));

        $numericTenantId = $this->resolveNumericTenantId($tenantId);
        if ($tenantId !== 'default' && $numericTenantId === null) {
            $this->purgeTenantFeatures($tenantId);
            return [
                'items' => [],
                'next_cursor' => null,
                'has_more' => false,
                'session_id' => $sessionId ?? '',
                'algorithm_version' => 1,
                'preference_version' => 1,
                'learn_from_behavior' => false,
                'source' => $source,
                'sort' => $sort,
            ];
        }

        $currentRank = 0;
        $currentSessionId = $sessionId;

        if (!empty($cursor)) {
            $decoded = $this->sessionManager->decodeCursor($cursor);
            if ($decoded === null) {
                throw new HttpException(400, 'feeds.invalid_cursor');
            }
            if ($sessionId !== null && !hash_equals($sessionId, (string)$decoded['session_id'])) {
                throw new HttpException(400, 'feeds.invalid_cursor');
            }
            $currentSessionId = (string)$decoded['session_id'];
            $currentRank = (int)$decoded['rank_position'];
        }

        $ownerId = $sessionOwnerId ?? $userId;
        $session = $this->sessionManager->getOrCreateSession($tenantId, $ownerId, $currentSessionId, $source, $sort);
        $this->sessionManager->generateSessionItems($session, 100, $currentRank);
        $preferences = $this->sessionManager->getPreferences($tenantId, $ownerId);

        $sessionId = (string)$session['session_id'];
        $cards = $this->fetchHydratedCards($session, $tenantId, $numericTenantId, $userId, $currentRank, $limit);

        $hasMore = count($cards) > $limit;
        if ($hasMore) {
            array_pop($cards);
        }
        $lastCard = end($cards);
        $lastRank = is_array($lastCard) ? (int)$lastCard['rank_position'] : $currentRank;
        foreach ($cards as &$card) {
            unset($card['rank_position']);
        }
        unset($card);

        $nextCursor = ($hasMore && $lastRank > 0)
            ? $this->sessionManager->encodeCursor($sessionId, $lastRank)
            : null;

        return [
            'items' => $cards,
            'next_cursor' => $nextCursor,
            'has_more' => $hasMore,
            'session_id' => $sessionId,
            'algorithm_version' => 1,
            'preference_version' => (int)$session['preference_version'],
            'learn_from_behavior' => (bool)$preferences['learn_from_behavior'],
            'source' => $source,
            'sort' => $sort,
        ];
    }

    public function resolveNumericTenantId(string $tenantId): ?int
    {
        return $this->indexer->resolveNumericTenantId($tenantId);
    }

    public function purgeTenantFeatures(string $tenantId): void
    {
        $this->indexer->purgeTenantFeatures($tenantId);
    }

    public function ensureTopicFeatures(string $tenantId): void
    {
        $this->indexer->ensureTopicFeatures($tenantId);
    }

    public function setForcedBlogActive(?bool $active): void
    {
        $this->hydrator->setForcedBlogActive($active);
    }

    public function getPopularFeed(?int $userId = null, int $page = 1, int $limit = 5): array
    {
        $tenantId = (string)($_SESSION['tenant_id'] ?? 'default');
        $resolvedUserId = $userId ?? (int)($_SESSION['user_id'] ?? (function_exists('current_user_id') ? (current_user_id() ?? 0) : 0));
        $userRoleId = $resolvedUserId > 0 ? (int)($_SESSION['role_id'] ?? 4) : 5;

        return $this->getFeed(
            $tenantId,
            $resolvedUserId,
            $userRoleId,
            null,
            $limit,
            null,
            null,
            FeedSourceType::ALL->value,
            FeedSortMode::POPULAR->value
        );
    }

    private function fetchHydratedCards(
        array $session,
        string $tenantId,
        ?int $numericTenantId,
        int $userId,
        int $currentRank,
        int $limit
    ): array {
        return $this->hydrator->hydrateCards($this->em, $session, $tenantId, $numericTenantId, $userId, $currentRank, $limit);
    }
}
