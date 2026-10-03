<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Application\Contracts\ContentAccessConstraintInterface;
use App\Database\Connection;
use App\Database\Query\JoinClause;
use App\Database\Query\QueryBuilder;
use PDO;

class FeedContentHydrator
{
    private FeedCardPresenter $cardPresenter;
    private ?ContentAccessConstraintInterface $contentAccess;
    private ?FeedSessionManager $sessionManager;
    private ?bool $forcedBlogActive = null;

    public function __construct(
        ?FeedCardPresenter $cardPresenter = null,
        ?ContentAccessConstraintInterface $contentAccess = null,
        ?FeedSessionManager $sessionManager = null
    ) {
        $this->cardPresenter = $cardPresenter ?? new FeedCardPresenter();
        $this->contentAccess = $contentAccess;
        $this->sessionManager = $sessionManager;
    }

    public function setForcedBlogActive(?bool $active): void
    {
        $this->forcedBlogActive = $active;
    }

    public function isBlogPluginActive(): bool
    {
        if ($this->forcedBlogActive !== null) {
            return $this->forcedBlogActive;
        }
        if (!class_exists(\App\Plugins\BlogPlugin\BlogPlugin::class)) {
            return false;
        }
        if (\App\Plugins\BlogPlugin\BlogPlugin::isAttached()) {
            return true;
        }
        if (function_exists('plugin_active') && plugin_active('blog')) {
            return true;
        }
        return false;
    }

    public function hydrateCards(
        Connection|PDO|\App\Database\MemoryPdo $pdo,
        array $session,
        string $tenantId,
        ?int $numericTenantId,
        int $userId,
        int $currentRank,
        int $limit
    ): array {
        $conn = $pdo instanceof Connection ? $pdo : new Connection($pdo);
        $sessionId = (string)$session['session_id'];
        $cards = [];
        $rankCursor = $currentRank;
        $batchSize = max(50, $limit * 2);
        $generationAttempted = false;

        $hasContentType = false;
        try {
            (new QueryBuilder($conn))->table('feed_session_items')->select('content_type')->limit(0)->get();
            $hasContentType = true;
        } catch (\Throwable) {
            $hasContentType = false;
        }

        while (count($cards) <= $limit) {
            $qb = (new QueryBuilder($conn))
                ->table('feed_session_items')
                ->where('session_id', $sessionId)
                ->where('rank_position', '>', $rankCursor)
                ->orderBy('rank_position', 'ASC')
                ->limit($batchSize);

            if ($hasContentType) {
                $qb->select('rank_position', 'content_type', 'content_id', 'thread_id', 'is_discovery', 'reason_code');
            } else {
                $qb->select(
                    'rank_position',
                    QueryBuilder::raw("'thread' as content_type"),
                    QueryBuilder::raw('thread_id as content_id'),
                    'thread_id',
                    'is_discovery',
                    'reason_code'
                );
            }
            $sessionItems = $qb->get();

            if (empty($sessionItems)) {
                if (!$generationAttempted && $this->sessionManager !== null) {
                    $generationAttempted = true;
                    $this->sessionManager->generateSessionItems($session, 100, $rankCursor);
                    $sessionItems = $qb->get();
                }
                if (empty($sessionItems)) {
                    break;
                }
            }

            $threadIds = [];
            $blogPostIds = [];
            foreach ($sessionItems as $item) {
                $cType = (string)($item['content_type'] ?? 'thread');
                $cId = (int)($item['content_id'] ?? ($item['thread_id'] ?? 0));
                $rPos = (int)$item['rank_position'];
                if ($rPos > $rankCursor) {
                    $rankCursor = $rPos;
                }

                if ($cType === 'blog') {
                    $blogPostIds[] = $cId;
                } else {
                    $threadIds[] = $cId > 0 ? $cId : (int)($item['thread_id'] ?? 0);
                }
            }

            $threadsMap = !empty($threadIds)
                ? $this->fetchThreadsDetails($conn, array_values(array_unique($threadIds)), $tenantId, $numericTenantId)
                : [];
            $blogsMap = !empty($blogPostIds)
                ? $this->fetchBlogDetails($conn, array_values(array_unique($blogPostIds)), $tenantId)
                : [];

            foreach ($sessionItems as $item) {
                $cType = (string)($item['content_type'] ?? 'thread');
                $cId = (int)($item['content_id'] ?? ($item['thread_id'] ?? 0));
                $row = null;

                if ($cType === 'blog' && isset($blogsMap[$cId])) {
                    $row = $blogsMap[$cId];
                } elseif ($cType !== 'blog') {
                    $tid = $cId > 0 ? $cId : (int)($item['thread_id'] ?? 0);
                    if (isset($threadsMap[$tid]) && ($this->contentAccess === null || $this->contentAccess->canAccessThread($userId, $tid))) {
                        $row = $threadsMap[$tid];
                    }
                }

                if ($row !== null) {
                    $row['rank_position'] = (int)$item['rank_position'];
                    $row['is_discovery'] = (int)$item['is_discovery'];
                    $row['reason_code'] = (string)$item['reason_code'];
                    $card = $this->cardPresenter->formatCard($row);
                    $card['html'] = $this->cardPresenter->renderCardHtml($card);
                    $cards[] = $card;
                }

                if (count($cards) > $limit) {
                    break 2;
                }
            }
        }

        return $cards;
    }

    private function fetchThreadsDetails(
        Connection $conn,
        array $threadIds,
        string $tenantId,
        ?int $numericTenantId
    ): array {
        if (empty($threadIds)) {
            return [];
        }

        $qb = (new QueryBuilder($conn))
            ->table('feed_topic_features', 'f')
            ->join('categories', function (JoinClause $j): void {
                $j->on('c.id', '=', 'f.category_id')
                  ->where('c.is_active', 1);
            }, 'c')
            ->join('threads', function (JoinClause $j): void {
                $j->on('t.id', '=', 'f.thread_id')
                  ->whereNull('t.deleted_at');
            }, 't')
            ->leftJoin('users', 'u.id', '=', 'f.author_id', 'u')
            ->select(
                'f.thread_id', 'f.title', 'f.slug', 'f.safe_excerpt', 'f.reply_count', 'f.view_count', 'f.like_count', 'f.thread_created_at',
                'f.category_id', 'c.name as category_name', 'c.slug as category_slug',
                'f.author_id', 'u.username as author_name', 'u.avatar as author_avatar'
            )
            ->whereIn('f.thread_id', array_values($threadIds))
            ->where('f.tenant_id', $tenantId);

        if ($tenantId === 'default') {
            if ($numericTenantId !== null) {
                $qb->where(function (QueryBuilder $q) use ($numericTenantId): void {
                    $q->where('t.tenant_id', $numericTenantId)->orWhereNull('t.tenant_id');
                })->where(function (QueryBuilder $q) use ($numericTenantId): void {
                    $q->where('c.tenant_id', $numericTenantId)->orWhereNull('c.tenant_id');
                });
            } else {
                $qb->where(function (QueryBuilder $q): void {
                    $q->whereNull('t.tenant_id')->orWhere('t.tenant_id', 1);
                })->where(function (QueryBuilder $q): void {
                    $q->whereNull('c.tenant_id')->orWhere('c.tenant_id', 1);
                });
            }
        } else {
            $qb->where('t.tenant_id', $numericTenantId)->where('c.tenant_id', $numericTenantId);
        }

        $rows = $qb->get();
        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['thread_id']] = array_merge($row, [
                'content_type' => 'thread',
                'content_id' => (int)$row['thread_id'],
            ]);
        }

        return $map;
    }

    private function fetchBlogDetails(
        Connection $conn,
        array $blogPostIds,
        string $tenantId
    ): array {
        if (empty($blogPostIds) || !$this->isBlogPluginActive()) {
            return [];
        }

        try {
            (new QueryBuilder($conn))->table('blog_posts')->limit(1)->get();
        } catch (\Throwable) {
            return [];
        }

        $now = date('Y-m-d H:i:s');
        $qb = (new QueryBuilder($conn))
            ->table('blog_posts', 'p')
            ->join('blog_post_revisions', 'r.id', '=', 'p.published_revision_id', 'r')
            ->leftJoin('users', 'u.id', '=', 'p.author_id', 'u')
            ->leftJoin('blog_revision_categories', 'rc.revision_id', '=', 'r.id', 'rc')
            ->leftJoin('blog_categories', 'c.id', '=', 'rc.category_id', 'c')
            ->select(
                'p.id', 'p.tenant_id', 'p.author_id', 'p.slug', 'p.reading_time', 'p.view_count',
                'p.created_at', 'p.published_at',
                'r.title', 'r.excerpt', 'r.cover_image_path',
                'u.username as author_name', 'u.avatar as author_avatar',
                'c.id as category_id', 'c.name as category_name', 'c.slug as category_slug'
            )
            ->whereIn('p.id', array_values($blogPostIds))
            ->where('p.status', 'published')
            ->where('r.status', 'approved')
            ->whereNotNull('p.published_revision_id')
            ->whereNull('p.deleted_at')
            ->where(function (QueryBuilder $q) use ($now): void {
                $q->whereNull('p.published_at')->orWhere('p.published_at', '<=', $now);
            });

        if ($tenantId !== 'default') {
            $qb->where('p.tenant_id', $tenantId);
        } else {
            $qb->where(function (QueryBuilder $q): void {
                $q->where('p.tenant_id', 'default')
                  ->orWhereNull('p.tenant_id')
                  ->orWhere('p.tenant_id', '');
            });
        }

        $rows = $qb->get();
        $map = [];
        foreach ($rows as $row) {
            $postId = (int)$row['id'];
            $createdAt = (string)($row['published_at'] ?? $row['created_at']);
            $authorName = (string)($row['author_name'] ?? (function_exists('__') ? __('feeds.guest', [], 'Misafir') : 'Misafir'));
            $catName = (string)($row['category_name'] ?? (function_exists('__') ? __('feeds.source_blog', [], 'Blog') : 'Blog'));
            $map[$postId] = [
                'content_type' => 'blog', 'content_id' => $postId, 'thread_id' => 0,
                'slug' => (string)$row['slug'], 'title' => (string)($row['title'] ?? ''),
                'safe_excerpt' => (string)($row['excerpt'] ?? ''), 'cover_image' => (string)($row['cover_image_path'] ?? ''),
                'reading_time' => (int)($row['reading_time'] ?? 1), 'author_id' => (int)$row['author_id'],
                'author_name' => $authorName, 'author_avatar' => (string)($row['author_avatar'] ?? ''),
                'category_id' => (int)($row['category_id'] ?? 0), 'category_name' => $catName,
                'category_slug' => (string)($row['category_slug'] ?? 'blog'),
                'thread_created_at' => $createdAt, 'created_at' => $createdAt,
                'reply_count' => 0, 'view_count' => (int)$row['view_count'], 'like_count' => 0,
            ];
        }

        return $map;
    }
}
