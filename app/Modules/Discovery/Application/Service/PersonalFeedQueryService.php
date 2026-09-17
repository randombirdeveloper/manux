<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\CommunityFeatureRepositoryInterface;
use App\Infrastructure\Persistence\DatabaseCommunityFeatureRepository;

final class PersonalFeedQueryService
{
    private EntityStoreInterface $entityStore;
    private CommunityFeatureRepositoryInterface $featureRepo;

    public function __construct(
        EntityStoreInterface|Connection|null $entityStoreOrConnection = null,
        ?CommunityFeatureRepositoryInterface $featureRepo = null
    ) {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }

        $this->featureRepo = $featureRepo ?? (function_exists('app') && app()->has(CommunityFeatureRepositoryInterface::class)
            ? app(CommunityFeatureRepositoryInterface::class)
            : new DatabaseCommunityFeatureRepository($this->entityStore));
    }

    public function isPersonalFeedEnabled(string $tenantId = 'default'): bool
    {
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

        $items = [];

        try {
            $readPositions = $this->entityStore->tableFind(
                'read_positions',
                ['user_id' => $userId, 'tenant_id' => $tenantId],
                ['updated_at' => 'DESC'],
                $limit
            );

            foreach ($readPositions as $rp) {
                $threadId = (int)($rp['thread_id'] ?? 0);
                if ($threadId <= 0) {
                    continue;
                }
                $thread = $this->entityStore->find(Thread::class, $threadId);
                if ($thread instanceof Thread) {
                    $items[] = [
                        'id' => (int)$thread->id,
                        'title' => (string)$thread->title,
                        'slug' => (string)$thread->slug,
                        'author_id' => (int)$thread->user_id,
                        'category_id' => (int)$thread->category_id,
                        'view_count' => (int)$thread->views,
                        'is_locked' => (int)$thread->is_locked,
                        'is_pinned' => (int)$thread->is_pinned,
                        'created_at' => (string)$thread->created_at,
                        'updated_at' => (string)$thread->updated_at,
                        'feed_reason' => 'continue_reading',
                        'feed_activity_at' => (string)($rp['updated_at'] ?? $thread->updated_at),
                    ];
                }
            }
        } catch (\Throwable $e) {
            error_log('[PersonalFeedQueryService] continue_reading query error: ' . $e->getMessage());
        }

        try {
            $subscriptions = $this->entityStore->tableFind(
                'thread_subscriptions',
                ['user_id' => $userId, 'tenant_id' => $tenantId],
                ['created_at' => 'DESC'],
                $limit
            );

            foreach ($subscriptions as $sub) {
                $threadId = (int)($sub['thread_id'] ?? 0);
                if ($threadId <= 0) {
                    continue;
                }
                $thread = $this->entityStore->find(Thread::class, $threadId);
                if ($thread instanceof Thread) {
                    $items[] = [
                        'id' => (int)$thread->id,
                        'title' => (string)$thread->title,
                        'slug' => (string)$thread->slug,
                        'author_id' => (int)$thread->user_id,
                        'category_id' => (int)$thread->category_id,
                        'view_count' => (int)$thread->views,
                        'is_locked' => (int)$thread->is_locked,
                        'is_pinned' => (int)$thread->is_pinned,
                        'created_at' => (string)$thread->created_at,
                        'updated_at' => (string)$thread->updated_at,
                        'feed_reason' => 'subscribed_topic',
                        'feed_activity_at' => (string)$thread->updated_at,
                    ];
                }
            }
        } catch (\Throwable $e) {
            error_log('[PersonalFeedQueryService] subscribed_topic query error: ' . $e->getMessage());
        }

        try {
            $notifications = $this->entityStore->tableFind(
                'notifications',
                ['user_id' => $userId, 'type' => 'mention'],
                ['created_at' => 'DESC'],
                $limit
            );

            foreach ($notifications as $notif) {
                $threadId = 0;
                $data = json_decode((string)($notif['data'] ?? ''), true);
                if (is_array($data) && isset($data['thread_id'])) {
                    $threadId = (int)$data['thread_id'];
                }

                if ($threadId > 0) {
                    $thread = $this->entityStore->find(Thread::class, $threadId);
                    if ($thread instanceof Thread) {
                        $items[] = [
                            'id' => (int)$thread->id,
                            'title' => (string)$thread->title,
                            'slug' => (string)$thread->slug,
                            'author_id' => (int)$thread->user_id,
                            'category_id' => (int)$thread->category_id,
                            'view_count' => (int)$thread->views,
                            'is_locked' => (int)$thread->is_locked,
                            'is_pinned' => (int)$thread->is_pinned,
                            'created_at' => (string)$thread->created_at,
                            'updated_at' => (string)$thread->updated_at,
                            'feed_reason' => 'mention',
                            'feed_activity_at' => (string)($notif['created_at'] ?? ''),
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('[PersonalFeedQueryService] mention query error: ' . $e->getMessage());
        }

        $unique = [];
        foreach ($items as $item) {
            $tid = $item['id'];
            if (!isset($unique[$tid])) {
                $unique[$tid] = $item;
            } else {
                if (strcmp((string)$item['feed_activity_at'], (string)$unique[$tid]['feed_activity_at']) > 0) {
                    $unique[$tid] = $item;
                }
            }
        }

        $resultList = array_values($unique);
        usort($resultList, static function (array $a, array $b): int {
            return strcmp((string)($b['feed_activity_at'] ?? ''), (string)($a['feed_activity_at'] ?? ''));
        });

        return [
            'feature_enabled' => true,
            'items' => array_slice($resultList, 0, $limit),
        ];
    }
}
