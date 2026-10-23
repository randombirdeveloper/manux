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
        return extension_active('blog');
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
                $qb->select('rank_position', QueryBuilder::raw("'thread' as content_type"), QueryBuilder::raw('thread_id as content_id'), 'thread_id', 'is_discovery', 'reason_code');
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
                'f.thread_id',
                'f.title',
                't.title as raw_thread_title',
                'f.slug',
                'f.safe_excerpt',
                't.content as raw_thread_content',
                'f.reply_count',
                'f.view_count',
                'f.like_count',
                'f.thread_created_at',
                'f.category_id',
                'c.name as category_name',
                'c.slug as category_slug',
                'f.author_id',
                't.author_name as guest_author_name',
                'u.username as author_name',
                'u.avatar as author_avatar'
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
            $rawTitle = trim((string)($row['raw_thread_title'] ?? ''));
            if ($rawTitle !== '' && (str_starts_with($rawTitle, 'i18n:') || str_starts_with($rawTitle, '{')) && function_exists('localized_value')) {
                $row['title'] = (string)localized_value($rawTitle);
            }
            $rawContent = trim((string)($row['raw_thread_content'] ?? ''));
            if ($rawContent !== '' && (str_starts_with($rawContent, 'i18n:') || str_starts_with($rawContent, '{'))) {
                $row['safe_excerpt'] = (new FeedExcerptService())->generateExcerpt($rawContent);
            }
            unset($row['raw_thread_title'], $row['raw_thread_content']);
            $authorName = !empty($row['guest_author_name'])
                ? (string)$row['guest_author_name']
                : (!empty($row['author_name']) ? (string)$row['author_name'] : '');
            $row['author_name'] = $authorName;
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

        return (new FeedBlogDetailsFetcher())->fetch($conn, $blogPostIds, $tenantId);
    }
}
