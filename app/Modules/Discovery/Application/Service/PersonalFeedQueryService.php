<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Core\FeatureFlags;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\CommunityFeatureRepositoryInterface;
use App\Infrastructure\Persistence\DatabaseCommunityFeatureRepository;

final class PersonalFeedQueryService
{
    private EntityStoreInterface $entityStore;
    private CommunityFeatureRepositoryInterface $featureRepo;
    private FeedScoringEngine $scoringEngine;
    private ?Connection $connection;

    public function __construct(
        EntityStoreInterface|Connection|null $entityStoreOrConnection = null,
        ?CommunityFeatureRepositoryInterface $featureRepo = null,
        ?FeedScoringEngine $scoringEngine = null
    ) {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
            $this->connection = function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : null;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->connection = $entityStoreOrConnection;
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
            $this->connection = app()->has(Connection::class) ? app(Connection::class) : null;
        } else {
            $this->entityStore = new EntityManager();
            $this->connection = null;
        }

        $this->featureRepo = $featureRepo ?? (function_exists('app') && app()->has(CommunityFeatureRepositoryInterface::class)
            ? app(CommunityFeatureRepositoryInterface::class)
            : new DatabaseCommunityFeatureRepository($this->entityStore));

        $this->scoringEngine = $scoringEngine ?? new FeedScoringEngine();
    }

    public function isPersonalFeedEnabled(string $tenantId = 'default'): bool
    {
        $tenantInt = is_numeric($tenantId) ? (int)$tenantId : null;
        if (!FeatureFlags::isEnabled('personal_feed_v2', null, $tenantInt)) {
            return false;
        }

        return $this->featureRepo->isEnabled('personal_feed', $tenantId);
    }

    public function getPersonalFeed(int $userId, string $tenantId = 'default', int $limit = 20): array
    {
        if (!$this->isPersonalFeedEnabled($tenantId)) {
            return [
                'feature_enabled' => false,
                'items' => [],
            ];
        }

        if ($userId <= 0) {
            return [
                'feature_enabled' => true,
                'items' => [],
            ];
        }

        $threadMeta = [];

        try {
            $readPositions = $this->entityStore->tableFind(
                'read_positions',
                ['user_id' => $userId, 'tenant_id' => $tenantId],
                ['updated_at' => 'DESC'],
                $limit
            );

            foreach ($readPositions as $rp) {
                $tId = (int)($rp['thread_id'] ?? 0);
                if ($tId > 0 && !isset($threadMeta[$tId])) {
                    $threadMeta[$tId] = [
                        'feed_reason' => 'continue_reading',
                        'feed_activity_at' => (string)($rp['updated_at'] ?? ''),
                    ];
                }
            }
        } catch (\Throwable $e) {
            $readPositions = [];
            error_log('[PersonalFeedQueryService] read_positions: ' . $e->getMessage());
        }

        try {
            $subscriptions = $this->entityStore->tableFind(
                'thread_subscriptions',
                ['user_id' => $userId, 'tenant_id' => $tenantId],
                ['created_at' => 'DESC'],
                $limit
            );

            foreach ($subscriptions as $sub) {
                $tId = (int)($sub['thread_id'] ?? 0);
                if ($tId > 0 && !isset($threadMeta[$tId])) {
                    $threadMeta[$tId] = [
                        'feed_reason' => 'subscribed_topic',
                        'feed_activity_at' => (string)($sub['created_at'] ?? ''),
                    ];
                }
            }
        } catch (\Throwable $e) {
            $subscriptions = [];
            error_log('[PersonalFeedQueryService] subscriptions: ' . $e->getMessage());
        }

        try {
            $notifications = $this->entityStore->tableFind(
                'notifications',
                ['user_id' => $userId, 'type' => 'mention'],
                ['created_at' => 'DESC'],
                $limit
            );

            foreach ($notifications as $notif) {
                $data = json_decode((string)($notif['data'] ?? ''), true);
                if (is_array($data) && isset($data['thread_id'])) {
                    $tId = (int)$data['thread_id'];
                    if ($tId > 0 && !isset($threadMeta[$tId])) {
                        $threadMeta[$tId] = [
                            'feed_reason' => 'mention',
                            'feed_activity_at' => (string)($notif['created_at'] ?? ''),
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            $notifications = [];
            error_log('[PersonalFeedQueryService] notifications: ' . $e->getMessage());
        }

        if (empty($threadMeta)) {
            return [
                'feature_enabled' => true,
                'items' => [],
            ];
        }

        $threadIds = array_keys($threadMeta);
        $items = [];

        if ($this->connection !== null) {
            $threadRows = (new \App\Database\Query\QueryBuilder($this->connection))
                ->table('threads')
                ->whereIn('id', $threadIds)
                ->where('is_locked', 0)
                ->get();

            foreach ($threadRows as $row) {
                $tId = (int)$row['id'];
                $meta = $threadMeta[$tId] ?? ['feed_reason' => 'recommended', 'feed_activity_at' => (string)($row['updated_at'] ?? '')];

                $items[] = [
                    'id' => $tId,
                    'title' => localized_value((string)$row['title']),
                    'slug' => (string)$row['slug'],
                    'author_id' => (int)($row['user_id'] ?? 0),
                    'category_id' => (int)($row['category_id'] ?? 0),
                    'view_count' => (int)($row['views'] ?? 0),
                    'is_locked' => (int)($row['is_locked'] ?? 0),
                    'is_pinned' => (int)($row['is_pinned'] ?? 0),
                    'created_at' => (string)($row['created_at'] ?? ''),
                    'updated_at' => (string)($row['updated_at'] ?? ''),
                    'feed_reason' => $meta['feed_reason'],
                    'feed_activity_at' => $meta['feed_activity_at'],
                ];
            }
        } else {
            foreach ($threadIds as $tId) {
                $thread = $this->entityStore->find(Thread::class, $tId);
                if ($thread instanceof Thread) {
                    $meta = $threadMeta[$tId] ?? ['feed_reason' => 'recommended', 'feed_activity_at' => (string)$thread->updated_at];
                    $items[] = [
                        'id' => (int)$thread->id,
                        'title' => localized_value((string)$thread->title),
                        'slug' => (string)$thread->slug,
                        'author_id' => (int)$thread->user_id,
                        'category_id' => (int)$thread->category_id,
                        'view_count' => (int)$thread->views,
                        'is_locked' => (int)$thread->is_locked,
                        'is_pinned' => (int)$thread->is_pinned,
                        'created_at' => (string)$thread->created_at,
                        'updated_at' => (string)$thread->updated_at,
                        'feed_reason' => $meta['feed_reason'],
                        'feed_activity_at' => $meta['feed_activity_at'],
                    ];
                }
            }
        }

        $rankedItems = $this->scoringEngine->applyDiversityRanking($items, 4);

        usort($rankedItems, static function (array $a, array $b): int {
            return strcmp((string)($b['feed_activity_at'] ?? ''), (string)($a['feed_activity_at'] ?? ''));
        });

        return [
            'feature_enabled' => true,
            'items' => array_slice($rankedItems, 0, $limit),
        ];
    }
}
