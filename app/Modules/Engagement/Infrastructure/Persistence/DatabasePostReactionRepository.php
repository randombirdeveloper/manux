<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\PostReaction;
use App\Domain\Entities\User;
use App\Domain\Repositories\PostReactionRepositoryInterface as LegacyPostReactionRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Shared\Domain\Clock\ClockInterface;
use App\Shared\Infrastructure\Clock\SystemClock;

class DatabasePostReactionRepository implements PostReactionRepositoryInterface, LegacyPostReactionRepositoryInterface
{
    private EntityStoreInterface $em;
    private ClockInterface $clock;

    public function __construct(
        ?Connection $connection = null,
        ?ClockInterface $clock = null,
        ?EntityStoreInterface $em = null
    ) {
        if ($em !== null) {
            $this->em = $em;
        } elseif ($connection !== null) {
            $this->em = new EntityManager($connection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->em = app(EntityStoreInterface::class);
        } else {
            $this->em = new EntityManager();
        }
        $this->clock = $clock ?? new SystemClock();
    }

    public function addIfAbsent(int $tenantId, int $postId, int $userId, string $reactionType): bool
    {
        $exists = $this->em->exists(PostReaction::class, [
            'tenant_id' => $tenantId,
            'post_id' => $postId,
            'user_id' => $userId,
            'reaction_type' => $reactionType,
        ]);

        if ($exists) {
            return false;
        }

        $reaction = new PostReaction();
        $reaction->tenant_id = $tenantId;
        $reaction->post_id = $postId;
        $reaction->user_id = $userId;
        $reaction->reaction_type = $reactionType;
        $reaction->created_at = $this->clock->now()->format('Y-m-d H:i:s');

        try {
            $this->em->save($reaction);
            return true;
        } catch (\Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function removeIfExists(int $tenantId, int $postId, int $userId, string $reactionType): bool
    {
        return $this->em->deleteWhere(PostReaction::class, [
            'tenant_id' => $tenantId,
            'post_id' => $postId,
            'user_id' => $userId,
            'reaction_type' => $reactionType,
        ]) > 0;
    }

    public function remove(int $tenantId, int $postId, int $userId, string $reactionType): bool
    {
        return $this->removeIfExists($tenantId, $postId, $userId, $reactionType);
    }

    public function summariesForPosts(int $tenantId, array $postIds, ?int $currentUserId = null): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $postIds), static fn (int $id): bool => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        $reactions = $this->em->findBy(PostReaction::class, [
            'tenant_id' => $tenantId,
            'post_id' => $cleanIds,
        ]);

        $postReactionCounts = [];
        $userReacted = [];

        foreach ($reactions as $r) {
            $pid = (int)$r->post_id;
            $type = (string)$r->reaction_type;
            $postReactionCounts[$pid][$type] = ($postReactionCounts[$pid][$type] ?? 0) + 1;
            if ($currentUserId !== null && (int)$r->user_id === $currentUserId) {
                $userReacted[$pid][$type] = true;
            }
        }

        $summaries = [];
        foreach ($cleanIds as $pid) {
            $summaries[$pid] = [
                'post_id' => $pid,
                'total' => 0,
                'reactions' => [],
            ];
        }

        foreach ($postReactionCounts as $pid => $types) {
            if (!isset($summaries[$pid])) {
                continue;
            }
            foreach ($types as $type => $count) {
                $summaries[$pid]['total'] += $count;
                $summaries[$pid]['reactions'][] = [
                    'type' => $type,
                    'count' => $count,
                    'reacted_by_me' => isset($userReacted[$pid][$type]),
                ];
            }
        }

        return $summaries;
    }

    public function userReactionsForPost(int $tenantId, int $postId, int $userId): array
    {
        return array_map('strval', $this->em->pluck(PostReaction::class, 'reaction_type', [
            'tenant_id' => $tenantId,
            'post_id' => $postId,
            'user_id' => $userId,
        ]));
    }

    public function reactors(int $tenantId, int $postId, ?string $type = null, int $limit = 50, ?string $lastCreatedAt = null, ?int $lastId = null): array
    {
        $criteria = [
            'tenant_id' => $tenantId,
            'post_id' => $postId,
        ];
        if ($type !== null && $type !== '') {
            $criteria['reaction_type'] = $type;
        }

        $safeLimit = max(1, min($limit, 100));

        $allReactions = $this->em->findBy(
            PostReaction::class,
            $criteria,
            ['created_at' => 'DESC', 'id' => 'DESC']
        );

        if ($lastCreatedAt !== null && $lastId !== null) {
            $allReactions = array_values(array_filter($allReactions, static function (PostReaction $r) use ($lastCreatedAt, $lastId): bool {
                $c = (string)($r->created_at ?? '');
                $id = (int)($r->id ?? 0);
                return $c < $lastCreatedAt || ($c === $lastCreatedAt && $id < $lastId);
            }));
        }

        $reactions = array_slice($allReactions, 0, $safeLimit);

        if (empty($reactions)) {
            return [];
        }

        $userIds = array_values(array_unique(array_filter(
            array_map(static fn (PostReaction $r): int => (int)$r->user_id, $reactions),
            static fn (int $id): bool => $id > 0
        )));

        $userMap = [];
        if (!empty($userIds)) {
            $users = $this->em->findBy(User::class, ['id' => $userIds]);
            foreach ($users as $u) {
                if ($u->id !== null) {
                    $userMap[$u->id] = (string)$u->username;
                }
            }
        }

        $results = [];
        foreach ($reactions as $r) {
            $uid = (int)$r->user_id;
            $results[] = [
                'id' => (int)($r->id ?? 0),
                'user_id' => $uid,
                'reaction_type' => (string)$r->reaction_type,
                'created_at' => (string)$r->created_at,
                'username' => $userMap[$uid] ?? '',
            ];
        }

        return $results;
    }
}
