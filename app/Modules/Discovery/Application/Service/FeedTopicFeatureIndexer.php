<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\QueryBuilderInterface;
use App\Database\Query\Expression;
use App\Database\Query\JoinClause;

class FeedTopicFeatureIndexer
{
    private EntityStoreInterface $em;
    private FeedExcerptService $excerptService;

    public function __construct(?EntityStoreInterface $em = null, ?FeedExcerptService $excerptService = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->excerptService = $excerptService ?? new FeedExcerptService();
    }

    public function resolveNumericTenantId(string $tenantId): ?int
    {
        try {
            $row = $this->em->query('tenants')->select('id')->where('slug', $tenantId)->first();
            if ($row !== null && isset($row['id'])) {
                return (int)$row['id'];
            }

            if ($tenantId === 'default') {
                $fallback = $this->em->query('tenants')
                    ->select('id')
                    ->where(function (QueryBuilderInterface $q): void {
                        $q->where('slug', 'default')->orWhere('id', 1);
                    })
                    ->orderBy('id', 'ASC')
                    ->first();
                if ($fallback !== null && isset($fallback['id'])) {
                    return (int)$fallback['id'];
                }
                return 1;
            }
        } catch (\Throwable) {
            return $tenantId === 'default' ? 1 : null;
        }

        return null;
    }

    public function purgeTenantFeatures(string $tenantId): void
    {
        $this->em->query('feed_topic_features')->where('tenant_id', $tenantId)->delete();
    }

    public function getAllTenantSlugs(): array
    {
        try {
            $rows = $this->em->query('tenants')->select('slug')->get();
            $slugs = array_column($rows, 'slug');
            if (!empty($slugs)) {
                return array_values(array_unique(array_merge(['default'], array_filter($slugs, 'is_string'))));
            }
        } catch (\Throwable) {
            return ['default'];
        }

        return ['default'];
    }

    public function ensureTopicFeatures(string $tenantId): void
    {
        $numericTenantId = $this->resolveNumericTenantId($tenantId);

        if ($tenantId !== 'default' && $numericTenantId === null) {
            $this->purgeTenantFeatures($tenantId);
            return;
        }

        $qb = $this->em->query('threads', 't')
            ->join('categories', function (JoinClause $j): void {
                $j->on('c.id', '=', 't.category_id')->where('c.is_active', 1);
            }, 'c')
            ->leftJoin('posts', function (JoinClause $j) use ($tenantId, $numericTenantId): void {
                $j->on('p.thread_id', '=', 't.id')->whereNull('p.deleted_at');
                if ($tenantId === 'default') {
                    if ($numericTenantId !== null) {
                        $j->where(function (JoinClause $q) use ($numericTenantId): void {
                            $q->where('p.tenant_id', $numericTenantId)->orWhereNull('p.tenant_id');
                        });
                    } else {
                        $j->where(function (JoinClause $q): void {
                            $q->whereNull('p.tenant_id')->orWhere('p.tenant_id', 1);
                        });
                    }
                } else {
                    $j->where('p.tenant_id', $numericTenantId);
                }
            }, 'p')
            ->select(
                't.id',
                't.category_id',
                't.user_id',
                't.title',
                't.slug',
                't.content',
                't.views',
                't.is_locked',
                't.is_pinned',
                't.created_at',
                't.updated_at',
                new Expression('COUNT(p.id) AS post_count')
            )
            ->whereNull('t.deleted_at');

        if ($tenantId === 'default') {
            if ($numericTenantId !== null) {
                $qb->where(function (QueryBuilderInterface $q) use ($numericTenantId): void {
                    $q->where('t.tenant_id', $numericTenantId)->orWhereNull('t.tenant_id');
                })->where(function (QueryBuilderInterface $q) use ($numericTenantId): void {
                    $q->where('c.tenant_id', $numericTenantId)->orWhereNull('c.tenant_id');
                });
            } else {
                $qb->where(function (QueryBuilderInterface $q): void {
                    $q->whereNull('t.tenant_id')->orWhere('t.tenant_id', 1);
                })->where(function (QueryBuilderInterface $q): void {
                    $q->whereNull('c.tenant_id')->orWhere('c.tenant_id', 1);
                });
            }
        } else {
            $qb->where('t.tenant_id', $numericTenantId)->where('c.tenant_id', $numericTenantId);
        }

        $qb->groupBy('t.id', 't.category_id', 't.user_id', 't.title', 't.slug', 't.content', 't.views', 't.is_locked', 't.is_pinned', 't.created_at', 't.updated_at')
           ->orderBy('t.id', 'DESC')
           ->limit(500);

        $threads = $qb->get();

        if (empty($threads)) {
            $this->purgeTenantFeatures($tenantId);
            return;
        }

        $existingRows = $this->em->query('feed_topic_features')
            ->select('thread_id', 'category_id', 'author_id', 'title', 'slug', 'reply_count', 'view_count', 'is_pinned', 'is_locked')
            ->where('tenant_id', $tenantId)
            ->get();
        $existingByThreadId = [];
        foreach ($existingRows as $row) {
            $existingByThreadId[(int)$row['thread_id']] = $row;
        }

        $now = date('Y-m-d H:i:s');
        $uniqueKeys = ['thread_id'];
        $updateColumns = [
            'tenant_id', 'category_id', 'author_id', 'title', 'slug', 'safe_excerpt',
            'reply_count', 'view_count', 'is_pinned', 'is_locked', 'thread_created_at', 'updated_at',
        ];

        $activeThreadIds = [];
        $rowsToUpsert = [];
        foreach ($threads as $t) {
            $threadId = (int)$t['id'];
            $activeThreadIds[$threadId] = true;
            $replyCount = max(0, (int)$t['post_count'] - 1);
            $categoryId = (int)$t['category_id'];
            $authorId = (int)$t['user_id'];
            $title = localized_value((string)$t['title']);
            $slug = (string)$t['slug'];
            $viewCount = (int)$t['views'];
            $isPinned = (int)$t['is_pinned'];
            $isLocked = (int)$t['is_locked'];

            $existing = $existingByThreadId[$threadId] ?? null;
            if (
                $existing !== null
                && (int)$existing['category_id'] === $categoryId
                && (int)$existing['author_id'] === $authorId
                && (string)$existing['title'] === $title
                && (string)$existing['slug'] === $slug
                && (int)$existing['reply_count'] === $replyCount
                && (int)$existing['view_count'] === $viewCount
                && (int)$existing['is_pinned'] === $isPinned
                && (int)$existing['is_locked'] === $isLocked
            ) {
                continue;
            }

            $excerpt = $this->excerptService->generateExcerpt((string)$t['content'], 320);

            $rowsToUpsert[] = [
                'thread_id' => $threadId,
                'tenant_id' => $tenantId,
                'category_id' => $categoryId,
                'author_id' => $authorId,
                'title' => $title,
                'slug' => $slug,
                'safe_excerpt' => $excerpt,
                'reply_count' => $replyCount,
                'view_count' => $viewCount,
                'like_count' => 0,
                'random_key' => random_int(1, 10000),
                'is_pinned' => $isPinned,
                'is_locked' => $isLocked,
                'content_version' => 1,
                'thread_created_at' => (string)$t['created_at'],
                'updated_at' => $now,
            ];
        }

        if ($rowsToUpsert !== []) {
            $this->em->query('feed_topic_features')->upsert($rowsToUpsert, $uniqueKeys, $updateColumns);
        }

        $orphanedIds = [];
        foreach (array_keys($existingByThreadId) as $idInt) {
            if (!isset($activeThreadIds[$idInt])) {
                $orphanedIds[] = (int)$idInt;
            }
        }

        if (!empty($orphanedIds)) {
            $this->em->query('feed_topic_features')
                ->where('tenant_id', $tenantId)
                ->whereIn('thread_id', $orphanedIds)
                ->delete();
        }
    }

    public function indexSingleThread(int $threadId, string $tenantId = 'default'): void
    {
        $t = $this->em->query('threads', 't')
            ->join('categories', function (JoinClause $j): void {
                $j->on('c.id', '=', 't.category_id')->where('c.is_active', 1);
            }, 'c')
            ->leftJoin('posts', function (JoinClause $j): void {
                $j->on('p.thread_id', '=', 't.id')->whereNull('p.deleted_at');
            }, 'p')
            ->select(
                't.id',
                't.category_id',
                't.user_id',
                't.title',
                't.slug',
                't.content',
                't.views',
                't.is_locked',
                't.is_pinned',
                't.created_at',
                't.updated_at',
                new Expression('COUNT(p.id) AS post_count')
            )
            ->where('t.id', $threadId)
            ->whereNull('t.deleted_at')
            ->groupBy('t.id', 't.category_id', 't.user_id', 't.title', 't.slug', 't.content', 't.views', 't.is_locked', 't.is_pinned', 't.created_at', 't.updated_at')
            ->first();

        if (!$t) {
            $this->removeThread($threadId, $tenantId);
            return;
        }

        $excerpt = $this->excerptService->generateExcerpt((string)$t['content'], 320);
        $replyCount = max(0, (int)$t['post_count'] - 1);
        $now = date('Y-m-d H:i:s');

        $data = [
            'thread_id' => $threadId,
            'tenant_id' => $tenantId,
            'category_id' => (int)$t['category_id'],
            'author_id' => (int)$t['user_id'],
            'title' => localized_value((string)$t['title']),
            'slug' => (string)$t['slug'],
            'safe_excerpt' => $excerpt,
            'reply_count' => $replyCount,
            'view_count' => (int)$t['views'],
            'like_count' => 0,
            'random_key' => random_int(1, 10000),
            'is_pinned' => (int)$t['is_pinned'],
            'is_locked' => (int)$t['is_locked'],
            'content_version' => 1,
            'thread_created_at' => (string)$t['created_at'],
            'updated_at' => $now,
        ];

        $this->em->query('feed_topic_features')->upsert($data, ['thread_id'], array_keys($data));
    }

    public function removeThread(int $threadId, string $tenantId = 'default'): void
    {
        $this->em->query('feed_topic_features')
            ->where('thread_id', $threadId)
            ->where('tenant_id', $tenantId)
            ->delete();
    }
}
