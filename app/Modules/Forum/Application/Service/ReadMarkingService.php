<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\CategoryReadPosition;
use App\Domain\Entities\Post;
use App\Domain\Entities\ReadPosition;
use App\Domain\Entities\Thread;
use Throwable;

final class ReadMarkingService
{
    private array $memoryThreadReads = [];
    private array $memoryCategoryReads = [];

    public function __construct(
        private readonly ?EntityStoreInterface $entityStore = null,
        private readonly int $cutoffDays = 30
    ) {
    }

    public function markThreadRead(int $userId, int $threadId, int $lastReadPostId, ?string $readAt = null, string $tenantId = 'default'): void
    {
        if ($userId <= 0 || $threadId <= 0) {
            return;
        }
        $timestamp = $readAt ?? date('Y-m-d H:i:s');
        $prevMem = $this->memoryThreadReads[$tenantId][$userId][$threadId] ?? null;
        if (is_array($prevMem) && (int)($prevMem['last_read_post_id'] ?? 0) >= $lastReadPostId && (string)($prevMem['updated_at'] ?? '') >= $timestamp) {
            return;
        }
        $effectivePostId = is_array($prevMem) ? max($lastReadPostId, (int)($prevMem['last_read_post_id'] ?? 0)) : $lastReadPostId;
        $this->memoryThreadReads[$tenantId][$userId][$threadId] = ['last_read_post_id' => $effectivePostId, 'updated_at' => $timestamp];
        if ($this->entityStore === null) {
            return;
        }
        try {
            if (is_array($prevMem) && $this->entityStore instanceof \App\Database\EntityManager) {
                $this->entityStore->tableUpsert('read_positions', [
                    'user_id' => $userId, 'thread_id' => $threadId, 'tenant_id' => $tenantId,
                    'last_read_post_id' => $effectivePostId, 'updated_at' => $timestamp,
                ], ['user_id', 'thread_id', 'tenant_id']);
                return;
            }
            $existing = $this->entityStore->findOneBy(ReadPosition::class, ['user_id' => $userId, 'thread_id' => $threadId, 'tenant_id' => $tenantId]);
            if ($existing instanceof ReadPosition) {
                if ($lastReadPostId < $existing->last_read_post_id && $timestamp <= (string)$existing->updated_at) {
                    $this->memoryThreadReads[$tenantId][$userId][$threadId] = ['last_read_post_id' => $existing->last_read_post_id, 'updated_at' => $existing->updated_at];
                    return;
                }
                $existing->last_read_post_id = max($lastReadPostId, $existing->last_read_post_id);
                $existing->updated_at = $timestamp;
                $this->memoryThreadReads[$tenantId][$userId][$threadId]['last_read_post_id'] = $existing->last_read_post_id;
                $this->entityStore->save($existing);
                return;
            }
            $pos = new ReadPosition();
            $pos->user_id = $userId;
            $pos->thread_id = $threadId;
            $pos->tenant_id = $tenantId;
            $pos->last_read_post_id = $effectivePostId;
            $pos->updated_at = $timestamp;
            $this->entityStore->save($pos);
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function markCategoryRead(int $userId, int $categoryId, ?string $readAt = null, string $tenantId = 'default'): void
    {
        if ($userId <= 0 || $categoryId <= 0) {
            return;
        }
        $timestamp = $readAt ?? date('Y-m-d H:i:s');
        $prevCat = $this->memoryCategoryReads[$tenantId][$userId][$categoryId] ?? null;
        if (is_string($prevCat) && $prevCat >= $timestamp) {
            return;
        }
        $this->memoryCategoryReads[$tenantId][$userId][$categoryId] = $timestamp;
        if ($this->entityStore === null) {
            return;
        }
        try {
            if ($this->entityStore instanceof \App\Database\EntityManager) {
                $this->entityStore->tableUpsert('category_read_positions', [
                    'user_id' => $userId, 'category_id' => $categoryId, 'tenant_id' => $tenantId, 'last_read_at' => $timestamp,
                ], ['user_id', 'category_id', 'tenant_id']);
                return;
            }
            $existing = $this->entityStore->findOneBy(CategoryReadPosition::class, [
                'user_id' => $userId, 'category_id' => $categoryId, 'tenant_id' => $tenantId,
            ]);
            if ($existing instanceof CategoryReadPosition) {
                $existing->last_read_at = $timestamp;
                $this->entityStore->save($existing);
                return;
            }
            $this->entityStore->save(new CategoryReadPosition([
                'user_id' => $userId, 'category_id' => $categoryId, 'tenant_id' => $tenantId, 'last_read_at' => $timestamp,
            ]));
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function isThreadUnread(int $userId, Thread $thread, ?int $nowTimestamp = null, string $tenantId = 'default'): bool
    {
        if ($userId <= 0 || $thread->id === null || $thread->id <= 0) {
            return false;
        }
        $map = $this->getUnreadThreadMap($userId, [$thread], $nowTimestamp, $tenantId);
        return $map[(int)$thread->id] ?? false;
    }

    public function getUnreadThreadMap(
        int $userId,
        array $threads,
        ?int $nowTimestamp = null,
        string $tenantId = 'default'
    ): array {
        if ($userId <= 0 || empty($threads)) {
            return [];
        }

        $now = $nowTimestamp ?? time();
        $cutoffTs = $now - ($this->cutoffDays * 86400);

        $threadIds = [];
        $categoryIds = [];
        foreach ($threads as $t) {
            if ($t instanceof Thread && $t->id !== null && $t->id > 0) {
                $threadIds[] = (int)$t->id;
                if ($t->category_id > 0) {
                    $categoryIds[] = $t->category_id;
                }
            }
        }

        $threadReads = $this->memoryThreadReads[$tenantId][$userId] ?? [];
        $categoryReads = $this->memoryCategoryReads[$tenantId][$userId] ?? [];

        if ($this->entityStore !== null && !empty($threadIds)) {
            try {
                $dbThreadReads = $this->entityStore->findBy(ReadPosition::class, [
                    'user_id' => $userId, 'thread_id' => array_values(array_unique($threadIds)), 'tenant_id' => $tenantId,
                ]);
                foreach ($dbThreadReads as $rec) {
                    if ($rec instanceof ReadPosition) {
                        $this->memoryThreadReads[$tenantId][$userId][$rec->thread_id] = $threadReads[$rec->thread_id] = [
                            'last_read_post_id' => $rec->last_read_post_id, 'updated_at' => $rec->updated_at,
                        ];
                    }
                }
                if (!empty($categoryIds)) {
                    $dbCategoryReads = $this->entityStore->findBy(CategoryReadPosition::class, [
                        'user_id' => $userId, 'category_id' => array_values(array_unique($categoryIds)), 'tenant_id' => $tenantId,
                    ]);
                    foreach ($dbCategoryReads as $catRec) {
                        if ($catRec instanceof CategoryReadPosition) {
                            $this->memoryCategoryReads[$tenantId][$userId][$catRec->category_id] = $categoryReads[$catRec->category_id] = $catRec->last_read_at;
                        }
                    }
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        $result = [];
        foreach ($threads as $t) {
            if (!$t instanceof Thread || $t->id === null || $t->id <= 0) {
                continue;
            }

            $tid = (int)$t->id;
            $activityStr = (string)($t->last_post_at ?: ($t->updated_at ?: $t->created_at));
            $activityTs = $activityStr !== '' ? strtotime($activityStr) : false;

            if ($activityTs !== false && $activityTs < $cutoffTs) {
                $result[$tid] = false;
                continue;
            }

            $catReadStr = $categoryReads[$t->category_id] ?? null;
            if (is_string($catReadStr) && $catReadStr !== '' && $activityStr !== '' && $catReadStr >= $activityStr) {
                $result[$tid] = false;
                continue;
            }

            $tRead = $threadReads[$tid] ?? null;
            if ($tRead === null) {
                $result[$tid] = true;
                continue;
            }

            $lastReadPostId = (int)($tRead['last_read_post_id'] ?? 0);
            $lastReadAt = (string)($tRead['updated_at'] ?? '');

            if ($t->last_post_id !== null && $t->last_post_id > 0) {
                $result[$tid] = $lastReadPostId < $t->last_post_id;
            } elseif ($activityStr !== '' && $lastReadAt !== '') {
                $result[$tid] = $lastReadAt < $activityStr;
            } else {
                $result[$tid] = false;
            }
        }

        return $result;
    }

    public function resolveFirstUnreadPostId(
        int $userId,
        int $threadId,
        array $threadPosts,
        string $tenantId = 'default'
    ): ?int {
        if (empty($threadPosts)) {
            return null;
        }

        $lastReadPostId = (int)($this->memoryThreadReads[$tenantId][$userId][$threadId]['last_read_post_id'] ?? 0);

        if ($lastReadPostId === 0 && $this->entityStore !== null && $userId > 0) {
            try {
                $rec = $this->entityStore->findOneBy(ReadPosition::class, ['user_id' => $userId, 'thread_id' => $threadId, 'tenant_id' => $tenantId]);
                if ($rec instanceof ReadPosition) {
                    $lastReadPostId = $rec->last_read_post_id;
                    $this->memoryThreadReads[$tenantId][$userId][$threadId] = ['last_read_post_id' => $lastReadPostId, 'updated_at' => $rec->updated_at];
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        $lastId = null;
        foreach ($threadPosts as $post) {
            $pid = $post instanceof Post ? (int)($post->id ?? 0) : (int)($post['id'] ?? 0);
            if ($pid <= 0) {
                continue;
            }
            $lastId = $pid;
            if ($pid > $lastReadPostId) {
                return $pid;
            }
        }

        return $lastId;
    }

    public function pruneExpiredReadPositions(?int $nowTimestamp = null, string $tenantId = 'default'): int
    {
        $cutoffDate = date('Y-m-d H:i:s', ($nowTimestamp ?? time()) - ($this->cutoffDays * 86400));
        $pruned = 0;

        foreach ($this->memoryThreadReads[$tenantId] ?? [] as $uid => $threads) {
            foreach ($threads as $tid => $rec) {
                if (((string)($rec['updated_at'] ?? '')) < $cutoffDate) {
                    unset($this->memoryThreadReads[$tenantId][$uid][$tid]);
                    $pruned++;
                }
            }
        }
        foreach ($this->memoryCategoryReads[$tenantId] ?? [] as $uid => $cats) {
            foreach ($cats as $cid => $readAt) {
                if ((string)$readAt < $cutoffDate) {
                    unset($this->memoryCategoryReads[$tenantId][$uid][$cid]);
                    $pruned++;
                }
            }
        }

        if ($this->entityStore !== null) {
            try {
                $rQb = $this->entityStore->query('read_positions')
                    ->where('tenant_id', $tenantId)->where('updated_at', '<', $cutoffDate);
                if ($rQb instanceof \App\Database\Query\QueryBuilder) {
                    $pruned += $rQb->delete();
                }
                $cQb = $this->entityStore->query('category_read_positions')
                    ->where('tenant_id', $tenantId)->where('last_read_at', '<', $cutoffDate);
                if ($cQb instanceof \App\Database\Query\QueryBuilder) {
                    $pruned += $cQb->delete();
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        return $pruned;
    }
}
