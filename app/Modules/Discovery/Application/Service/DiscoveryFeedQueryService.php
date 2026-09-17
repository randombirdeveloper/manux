<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Auth\RbacEngine;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Exceptions\ForbiddenException;

class DiscoveryFeedQueryService
{
    private EntityManager $em;
    private FeedSessionManager $sessionManager;
    private FeedExcerptService $excerptService;
    private ?RbacEngine $rbac;

    public function __construct(
        ?EntityManager $em = null,
        ?FeedSessionManager $sessionManager = null,
        ?FeedExcerptService $excerptService = null,
        ?RbacEngine $rbac = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityManager::class)
            ? app(EntityManager::class)
            : new EntityManager(new Connection()));
        $this->sessionManager = $sessionManager ?? new FeedSessionManager($this->em);
        $this->excerptService = $excerptService ?? new FeedExcerptService();
        $this->rbac = $rbac ?? (function_exists('app') && app()->has(RbacEngine::class)
            ? app(RbacEngine::class)
            : null);
    }

    public function checkAccess(int $userId, int $userRoleId): bool
    {
        if ($this->rbac === null) {
            return true;
        }

        
        return $this->rbac->roleHasPermission($userRoleId, 'feed.discover.view');
    }

    public function getFeed(string $tenantId, int $userId, int $userRoleId, ?string $cursor = null, int $limit = 20, ?string $sessionId = null): array
    {
        if (!$this->checkAccess($userId, $userRoleId)) {
            throw new ForbiddenException('Keşif akışını görüntüleme yetkiniz bulunmamaktadır.');
        }

        $limit = max(1, min(40, $limit));
        $pdo = $this->em->getConnection()->getPdo();

        
        $this->ensureTopicFeatures($tenantId);

        $currentRank = 0;
        $currentSessionId = $sessionId;

        if (!empty($cursor)) {
            $decoded = $this->sessionManager->decodeCursor($cursor);
            if ($decoded !== null) {
                $currentSessionId = (string)$decoded['session_id'];
                $currentRank = (int)$decoded['rank_position'];
            }
        }

        $session = $this->sessionManager->getOrCreateSession($tenantId, $userId, $currentSessionId);
        $this->sessionManager->generateSessionItems($session, 100);

        $sessionId = (string)$session['session_id'];

        
        $itemStmt = $pdo->prepare('
            SELECT i.rank_position, i.thread_id, i.is_discovery, i.reason_code,
                   f.title, f.slug, f.safe_excerpt, f.reply_count, f.view_count, f.like_count, f.thread_created_at,
                   f.category_id, c.name as category_name, c.slug as category_slug,
                   f.author_id, u.username as author_name, u.avatar as author_avatar
            FROM feed_session_items i
            JOIN feed_topic_features f ON f.thread_id = i.thread_id
            JOIN categories c ON c.id = f.category_id
            LEFT JOIN users u ON u.id = f.author_id
            WHERE i.session_id = ? AND i.rank_position > ?
            ORDER BY i.rank_position ASC
            LIMIT ?
        ');
        $itemStmt->bindValue(1, $sessionId, \PDO::PARAM_STR);
        $itemStmt->bindValue(2, $currentRank, \PDO::PARAM_INT);
        $itemStmt->bindValue(3, $limit + 1, \PDO::PARAM_INT);
        $itemStmt->execute();

        $rows = $itemStmt->fetchAll(\PDO::FETCH_ASSOC);
        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
        }

        $cards = [];
        $lastRank = $currentRank;

        foreach ($rows as $row) {
            $lastRank = (int)$row['rank_position'];
            $threadId = (int)$row['thread_id'];
            $slug = (string)$row['slug'];
            $threadUrl = function_exists('thread_url')
                ? thread_url(['id' => $threadId, 'slug' => $slug, 'title' => (string)($row['title'] ?? '')])
                : (function_exists('route')
                    ? (!empty($slug) ? route('threads.show', ['slug' => $slug]) : route('threads.show', ['id' => $threadId]))
                    : (!empty($slug) ? '/konu/' . rawurlencode($slug) : '/thread/' . $threadId));

            $authorName = (string)($row['author_name'] ?? (function_exists('__') ? __('feeds.guest', [], 'Misafir') : 'Misafir'));
            $authorId = (int)$row['author_id'];
            $authorUrl = function_exists('route') && $authorId > 0
                ? route('user.profile', ['username' => $authorName, 'id' => (string)$authorId])
                : '/profil/' . rawurlencode($authorName);

            $catSlug = (string)$row['category_slug'];
            $categoryUrl = function_exists('route') && !empty($catSlug)
                ? route('categories.show', ['slug' => $catSlug])
                : '/kategori/' . rawurlencode($catSlug);

            $cards[] = [
                'thread_id' => $threadId,
                'title' => (string)$row['title'],
                'slug' => $slug,
                'url' => $threadUrl,
                'safe_excerpt' => (string)$row['safe_excerpt'],
                'author' => [
                    'id' => $authorId,
                    'name' => $authorName,
                    'avatar' => (string)($row['author_avatar'] ?? ''),
                    'url' => $authorUrl,
                ],
                'category' => [
                    'id' => (int)$row['category_id'],
                    'name' => (string)$row['category_name'],
                    'slug' => $catSlug,
                    'url' => $categoryUrl,
                ],
                'stats' => [
                    'replies' => (int)$row['reply_count'],
                    'views' => (int)$row['view_count'],
                    'likes' => (int)$row['like_count'],
                ],
                'created_at' => (string)$row['thread_created_at'],
                'created_at_human' => $this->timeAgo((string)$row['thread_created_at']),
                'is_discovery' => (bool)$row['is_discovery'],
                'reason_code' => (string)$row['reason_code'],
            ];
        }

        $nextCursor = ($hasMore && $lastRank > 0)
            ? $this->sessionManager->encodeCursor($sessionId, $lastRank)
            : null;

        return [
            'items' => $cards,
            'next_cursor' => $nextCursor,
            'has_more' => $hasMore,
            'session_id' => $sessionId,
            'algorithm_version' => 1,
        ];
    }

    public function ensureTopicFeatures(string $tenantId): void
    {
        $pdo = $this->em->getConnection()->getPdo();
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM feed_topic_features WHERE tenant_id = ?');
        $cntStmt->execute([$tenantId]);
        if ((int)$cntStmt->fetchColumn() > 0) {
            return;
        }

        
        $threadStmt = $pdo->prepare('
            SELECT t.id, t.category_id, t.user_id, t.title, t.slug, t.content, t.views, t.is_locked, t.is_pinned, t.created_at
            FROM threads t
            JOIN categories c ON c.id = t.category_id
            WHERE t.deleted_at IS NULL AND c.is_active = 1
            ORDER BY t.id DESC
            LIMIT 500
        ');
        $threadStmt->execute();
        $threads = $threadStmt->fetchAll(\PDO::FETCH_ASSOC);

        if (empty($threads)) {
            return;
        }

        $ins = $pdo->prepare('
            INSERT INTO feed_topic_features (
                thread_id, tenant_id, category_id, author_id, title, slug, safe_excerpt,
                reply_count, view_count, like_count, random_key, is_pinned, is_locked,
                content_version, thread_created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)
        ');

        $now = date('Y-m-d H:i:s');
        foreach ($threads as $t) {
            $excerpt = $this->excerptService->generateExcerpt((string)$t['content'], 320);
            $randomKey = random_int(1, 10000);
            $ins->execute([
                (int)$t['id'],
                $tenantId,
                (int)$t['category_id'],
                (int)$t['user_id'],
                (string)$t['title'],
                (string)$t['slug'],
                $excerpt,
                0,
                (int)$t['views'],
                0,
                $randomKey,
                (int)$t['is_pinned'],
                (int)$t['is_locked'],
                (string)$t['created_at'],
                $now,
            ]);
        }
    }

    private function timeAgo(string $datetime): string
    {
        $time = strtotime($datetime);
        if ($time === false) {
            return $datetime;
        }
        $diff = max(0, time() - $time);

        if ($diff < 60) {
            return function_exists('__') ? (string)__('feeds.time_just_now', [], 'az önce') : 'az önce';
        }
        if ($diff < 3600) {
            $m = (int)($diff / 60);
            return function_exists('__') ? (string)__('feeds.time_minutes_ago', ['count' => $m], "{$m} dakika önce") : "{$m} dakika önce";
        }
        if ($diff < 86400) {
            $h = (int)($diff / 3600);
            return function_exists('__') ? (string)__('feeds.time_hours_ago', ['count' => $h], "{$h} saat önce") : "{$h} saat önce";
        }
        if ($diff < 604800) {
            $d = (int)($diff / 86400);
            return function_exists('__') ? (string)__('feeds.time_days_ago', ['count' => $d], "{$d} gün önce") : "{$d} gün önce";
        }
        return date('d.m.Y', $time);
    }
}
