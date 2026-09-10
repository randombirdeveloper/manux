<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewQuery;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSnapshot;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewQueryPortInterface;
use PDO;
use Throwable;

final class DatabaseOverviewQueryPort implements OverviewQueryPortInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
        }
    }

    public function fetch(OverviewQuery $query): OverviewSnapshot
    {
        $tenantId = $this->resolveTenantId($query->tenantKey);
        $data = [];

        foreach ($query->blocks as $block) {
            $data[$block] = match ($block) {
                'recent_topics' => $this->fetchRecentTopics($query, $tenantId),
                'active_topics' => $this->fetchActiveTopics($query, $tenantId),
                'recent_replies' => $this->fetchRecentReplies($query, $tenantId),
                'most_replied_topics' => $this->fetchMostRepliedTopics($query, $tenantId),
                'most_viewed_topics' => $this->fetchMostViewedTopics($query, $tenantId),
                'unanswered_topics' => $this->fetchUnansweredTopics($query, $tenantId),
                'online_members' => $this->fetchOnlineMembers($query, $tenantId),
                'new_members' => $this->fetchNewMembers($query, $tenantId),
                'top_posters' => $this->fetchTopPosters($query, $tenantId),
                'highest_reputation_members' => $this->fetchHighestReputationMembers($query, $tenantId),
                'forum_totals' => $this->fetchForumTotals($query, $tenantId),
                default => [],
            };
        }

        return new OverviewSnapshot(
            tenantKey: $query->tenantKey,
            data: $data,
            generatedAt: date('Y-m-d H:i:s')
        );
    }

    private function fetchRecentTopics(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('recent_topics', 5);
            [$catSql, $catParams] = $this->buildCategoryFilterSql($query, 'c');
            $tenantSql = $this->buildTenantFilterSql('t', $tenantId);
            $visibilitySql = $this->buildThreadVisibilitySql('t');

            $sql = "SELECT t.id, t.title, t.slug, t.views, t.created_at, t.user_id,
                           u.username,
                           c.id AS category_id, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
                           (SELECT COUNT(*) FROM posts p WHERE p.thread_id = t.id AND p.deleted_at IS NULL" . $this->buildTenantFilterSql('p', $tenantId) . ") AS reply_count
                    FROM threads t
                    JOIN users u ON u.id = t.user_id AND u.deleted_at IS NULL
                    JOIN categories c ON c.id = t.category_id AND c.deleted_at IS NULL AND c.is_active = 1
                    WHERE t.deleted_at IS NULL
                      {$tenantSql}
                      {$visibilitySql}
                      {$catSql}
                    ORDER BY t.created_at DESC, t.id DESC
                    LIMIT {$limit}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($catParams);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchRecentTopics failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchActiveTopics(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('active_topics', 5);
            [$catSql, $catParams] = $this->buildCategoryFilterSql($query, 'c');
            $tenantSql = $this->buildTenantFilterSql('t', $tenantId);
            $visibilitySql = $this->buildThreadVisibilitySql('t');
            $postTenantSql = $this->buildTenantFilterSql('p', $tenantId);
            $postTenantSql2 = $this->buildTenantFilterSql('p2', $tenantId);

            $sql = "SELECT t.id, t.title, t.slug, t.views, t.created_at, t.user_id,
                           u.username,
                           c.id AS category_id, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
                           (SELECT COUNT(*) FROM posts p WHERE p.thread_id = t.id AND p.deleted_at IS NULL {$postTenantSql}) AS reply_count,
                           COALESCE((SELECT MAX(p2.created_at) FROM posts p2 WHERE p2.thread_id = t.id AND p2.deleted_at IS NULL {$postTenantSql2}), t.created_at) AS last_active_at
                    FROM threads t
                    JOIN users u ON u.id = t.user_id AND u.deleted_at IS NULL
                    JOIN categories c ON c.id = t.category_id AND c.deleted_at IS NULL AND c.is_active = 1
                    WHERE t.deleted_at IS NULL
                      {$tenantSql}
                      {$visibilitySql}
                      {$catSql}
                    ORDER BY last_active_at DESC, t.id DESC
                    LIMIT {$limit}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($catParams);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchActiveTopics failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchRecentReplies(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('recent_replies', 5);
            [$catSql, $catParams] = $this->buildCategoryFilterSql($query, 'c');
            $tenantSql = $this->buildTenantFilterSql('p', $tenantId);
            $visibilitySql = $this->buildThreadVisibilitySql('t');

            $sql = "SELECT p.id, p.thread_id, p.content, p.created_at, p.user_id,
                           u.username,
                           t.title AS thread_title, t.slug AS thread_slug,
                           c.id AS category_id, c.name AS category_name, c.slug AS category_slug
                    FROM posts p
                    JOIN threads t ON t.id = p.thread_id AND t.deleted_at IS NULL
                    JOIN users u ON u.id = p.user_id AND u.deleted_at IS NULL
                    JOIN categories c ON c.id = t.category_id AND c.deleted_at IS NULL AND c.is_active = 1
                    WHERE p.deleted_at IS NULL
                      {$tenantSql}
                      {$visibilitySql}
                      {$catSql}
                    ORDER BY p.created_at DESC
                    LIMIT {$limit}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($catParams);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!is_array($rows)) {
                return [];
            }

            foreach ($rows as &$row) {
                $plain = trim(strip_tags((string)($row['content'] ?? '')));
                $cleanPlain = (string)preg_replace('/\s+/', ' ', $plain);
                $row['excerpt'] = mb_strlen($cleanPlain) > 120 ? mb_substr($cleanPlain, 0, 120) . '...' : $cleanPlain;
            }
            unset($row);

            return $rows;
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchRecentReplies failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchMostRepliedTopics(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('most_replied_topics', 5);
            [$catSql, $catParams] = $this->buildCategoryFilterSql($query, 'c');
            $tenantSql = $this->buildTenantFilterSql('t', $tenantId);
            $visibilitySql = $this->buildThreadVisibilitySql('t');

            $periodDate = date('Y-m-d H:i:s', max(0, (int)strtotime("-{$query->popularityPeriodDays} days")));
            $params = array_merge($catParams, [':period_date' => $periodDate]);

            $sql = "SELECT t.id, t.title, t.slug, t.views, t.created_at, t.user_id,
                           u.username,
                           c.id AS category_id, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
                           COUNT(p.id) AS reply_count
                    FROM threads t
                    JOIN users u ON u.id = t.user_id AND u.deleted_at IS NULL
                    JOIN categories c ON c.id = t.category_id AND c.deleted_at IS NULL AND c.is_active = 1
                    LEFT JOIN posts p ON p.thread_id = t.id AND p.deleted_at IS NULL" . $this->buildTenantFilterSql('p', $tenantId) . "
                    WHERE t.deleted_at IS NULL
                      {$tenantSql}
                      {$visibilitySql}
                      {$catSql}
                      AND (t.created_at >= :period_date OR p.created_at >= :period_date)
                    GROUP BY t.id, t.title, t.slug, t.views, t.created_at, t.user_id, u.username, c.id, c.name, c.slug, c.icon
                    ORDER BY reply_count DESC, t.created_at DESC
                    LIMIT {$limit}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($rows)) {
                $fallbackSql = "SELECT t.id, t.title, t.slug, t.views, t.created_at, t.user_id,
                                      u.username,
                                      c.id AS category_id, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
                                      COUNT(p.id) AS reply_count
                               FROM threads t
                               JOIN users u ON u.id = t.user_id AND u.deleted_at IS NULL
                               JOIN categories c ON c.id = t.category_id AND c.deleted_at IS NULL AND c.is_active = 1
                               LEFT JOIN posts p ON p.thread_id = t.id AND p.deleted_at IS NULL" . $this->buildTenantFilterSql('p', $tenantId) . "
                               WHERE t.deleted_at IS NULL
                                 {$tenantSql}
                                 {$visibilitySql}
                                 {$catSql}
                               GROUP BY t.id, t.title, t.slug, t.views, t.created_at, t.user_id, u.username, c.id, c.name, c.slug, c.icon
                               ORDER BY reply_count DESC, t.created_at DESC
                               LIMIT {$limit}";
                $stmtFallback = $this->pdo->prepare($fallbackSql);
                $stmtFallback->execute($catParams);
                $rows = $stmtFallback->fetchAll(PDO::FETCH_ASSOC);
            }

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchMostRepliedTopics failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchMostViewedTopics(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('most_viewed_topics', 5);
            [$catSql, $catParams] = $this->buildCategoryFilterSql($query, 'c');
            $tenantSql = $this->buildTenantFilterSql('t', $tenantId);
            $visibilitySql = $this->buildThreadVisibilitySql('t');

            $periodDate = date('Y-m-d H:i:s', max(0, (int)strtotime("-{$query->popularityPeriodDays} days")));
            $params = array_merge($catParams, [':period_date' => $periodDate]);

            $sql = "SELECT t.id, t.title, t.slug, t.views, t.created_at, t.user_id,
                           u.username,
                           c.id AS category_id, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
                           (SELECT COUNT(*) FROM posts p WHERE p.thread_id = t.id AND p.deleted_at IS NULL" . $this->buildTenantFilterSql('p', $tenantId) . ") AS reply_count
                    FROM threads t
                    JOIN users u ON u.id = t.user_id AND u.deleted_at IS NULL
                    JOIN categories c ON c.id = t.category_id AND c.deleted_at IS NULL AND c.is_active = 1
                    WHERE t.deleted_at IS NULL
                      {$tenantSql}
                      {$visibilitySql}
                      {$catSql}
                      AND t.created_at >= :period_date
                    ORDER BY t.views DESC, t.created_at DESC
                    LIMIT {$limit}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($rows)) {
                $fallbackSql = "SELECT t.id, t.title, t.slug, t.views, t.created_at, t.user_id,
                                      u.username,
                                      c.id AS category_id, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
                                      (SELECT COUNT(*) FROM posts p WHERE p.thread_id = t.id AND p.deleted_at IS NULL" . $this->buildTenantFilterSql('p', $tenantId) . ") AS reply_count
                               FROM threads t
                               JOIN users u ON u.id = t.user_id AND u.deleted_at IS NULL
                               JOIN categories c ON c.id = t.category_id AND c.deleted_at IS NULL AND c.is_active = 1
                               WHERE t.deleted_at IS NULL
                                 {$tenantSql}
                                 {$visibilitySql}
                                 {$catSql}
                               ORDER BY t.views DESC, t.created_at DESC
                               LIMIT {$limit}";
                $stmtFallback = $this->pdo->prepare($fallbackSql);
                $stmtFallback->execute($catParams);
                $rows = $stmtFallback->fetchAll(PDO::FETCH_ASSOC);
            }

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchMostViewedTopics failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchUnansweredTopics(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('unanswered_topics', 5);
            [$catSql, $catParams] = $this->buildCategoryFilterSql($query, 'c');
            $tenantSql = $this->buildTenantFilterSql('t', $tenantId);
            $visibilitySql = $this->buildThreadVisibilitySql('t');

            $sql = "SELECT t.id, t.title, t.slug, t.views, t.created_at, t.user_id,
                           u.username,
                           c.id AS category_id, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
                           0 AS reply_count
                    FROM threads t
                    JOIN users u ON u.id = t.user_id AND u.deleted_at IS NULL
                    JOIN categories c ON c.id = t.category_id AND c.deleted_at IS NULL AND c.is_active = 1
                    WHERE t.deleted_at IS NULL
                      {$tenantSql}
                      {$visibilitySql}
                      {$catSql}
                      AND NOT EXISTS (
                          SELECT 1 FROM posts p 
                          WHERE p.thread_id = t.id AND p.deleted_at IS NULL" . $this->buildTenantFilterSql('p', $tenantId) . "
                      )
                    ORDER BY t.created_at DESC, t.id DESC
                    LIMIT {$limit}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($catParams);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchUnansweredTopics failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchOnlineMembers(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            if (!$this->hasTable('user_security_sessions')) {
                return [];
            }

            $limit = $query->getLimit('online_members', 5);
            $cutoff = date('Y-m-d H:i:s', max(0, (int)strtotime("-{$query->onlineWindowMinutes} minutes")));

            $membershipJoin = '';
            $membershipWhere = '';
            if ($tenantId !== null && $this->hasTable('tenant_memberships')) {
                $membershipJoin = 'JOIN tenant_memberships tm ON tm.user_id = u.id';
                $membershipWhere = "AND tm.tenant_id = {$tenantId} AND tm.status = 'active'";
            }

            $sql = "SELECT u.id, u.username, MAX(s.last_seen_at) AS last_seen_at
                    FROM user_security_sessions s
                    JOIN users u ON u.id = s.user_id AND u.deleted_at IS NULL AND u.is_active = 1
                    {$membershipJoin}
                    WHERE s.revoked_at IS NULL
                      AND s.last_seen_at >= :cutoff
                      {$membershipWhere}
                    GROUP BY u.id, u.username
                    ORDER BY last_seen_at DESC
                    LIMIT {$limit}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':cutoff' => $cutoff]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchOnlineMembers failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchNewMembers(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('new_members', 5);

            $membershipJoin = '';
            $membershipWhere = '';
            if ($tenantId !== null && $this->hasTable('tenant_memberships')) {
                $membershipJoin = 'JOIN tenant_memberships tm ON tm.user_id = u.id';
                $membershipWhere = "AND tm.tenant_id = {$tenantId} AND tm.status = 'active'";
            }

            $sql = "SELECT u.id, u.username, u.created_at
                    FROM users u
                    {$membershipJoin}
                    WHERE u.deleted_at IS NULL AND u.is_active = 1
                      {$membershipWhere}
                    ORDER BY u.created_at DESC
                    LIMIT {$limit}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchNewMembers failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchTopPosters(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('top_posters', 5);
            $tenantSql = $this->buildTenantFilterSql('p', $tenantId);

            $membershipJoin = '';
            $membershipWhere = '';
            if ($tenantId !== null && $this->hasTable('tenant_memberships')) {
                $membershipJoin = 'JOIN tenant_memberships tm ON tm.user_id = u.id';
                $membershipWhere = "AND tm.tenant_id = {$tenantId} AND tm.status = 'active'";
            }

            $sql = "SELECT u.id, u.username, COUNT(p.id) AS post_count
                    FROM posts p
                    JOIN users u ON u.id = p.user_id AND u.deleted_at IS NULL AND u.is_active = 1
                    {$membershipJoin}
                    WHERE p.deleted_at IS NULL
                      {$tenantSql}
                      {$membershipWhere}
                    GROUP BY u.id, u.username
                    ORDER BY post_count DESC
                    LIMIT {$limit}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchTopPosters failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchHighestReputationMembers(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $limit = $query->getLimit('highest_reputation_members', 5);

            $hasReputation = $this->hasColumn('users', 'reputation');
            if (!$hasReputation) {
                return [];
            }

            $membershipJoin = '';
            $membershipWhere = '';
            if ($tenantId !== null && $this->hasTable('tenant_memberships')) {
                $membershipJoin = 'JOIN tenant_memberships tm ON tm.user_id = u.id';
                $membershipWhere = "AND tm.tenant_id = {$tenantId} AND tm.status = 'active'";
            }

            $sql = "SELECT u.id, u.username, u.reputation
                    FROM users u
                    {$membershipJoin}
                    WHERE u.deleted_at IS NULL AND u.is_active = 1 AND u.reputation > 0
                      {$membershipWhere}
                    ORDER BY u.reputation DESC
                    LIMIT {$limit}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchHighestReputationMembers failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchForumTotals(OverviewQuery $query, ?int $tenantId): array
    {
        try {
            $tenantThreadSql = $this->buildTenantFilterSql('t', $tenantId);
            $tenantPostSql = $this->buildTenantFilterSql('p', $tenantId);
            $visibilitySql = $this->buildThreadVisibilitySql('t');
            [$catSql, $catParams] = $this->buildCategoryFilterSql($query, 'c');

            $threadsStmt = $this->pdo->prepare("SELECT COUNT(*) FROM threads t
                                                JOIN categories c ON c.id = t.category_id AND c.deleted_at IS NULL AND c.is_active = 1
                                                WHERE t.deleted_at IS NULL {$tenantThreadSql} {$visibilitySql} {$catSql}");
            $threadsStmt->execute($catParams);
            $totalTopics = (int)$threadsStmt->fetchColumn();

            $postsStmt = $this->pdo->prepare("SELECT COUNT(*) FROM posts p
                                              JOIN threads t ON t.id = p.thread_id AND t.deleted_at IS NULL
                                              JOIN categories c ON c.id = t.category_id AND c.deleted_at IS NULL AND c.is_active = 1
                                              WHERE p.deleted_at IS NULL {$tenantPostSql} {$visibilitySql} {$catSql}");
            $postsStmt->execute($catParams);
            $totalPosts = (int)$postsStmt->fetchColumn();

            $membershipWhere = '';
            $membershipJoin = '';
            if ($tenantId !== null && $this->hasTable('tenant_memberships')) {
                $membershipJoin = 'JOIN tenant_memberships tm ON tm.user_id = u.id';
                $membershipWhere = "AND tm.tenant_id = {$tenantId} AND tm.status = 'active'";
            }

            $membersStmt = $this->pdo->prepare("SELECT COUNT(*) FROM users u {$membershipJoin} WHERE u.deleted_at IS NULL AND u.is_active = 1 {$membershipWhere}");
            $membersStmt->execute();
            $totalMembers = (int)$membersStmt->fetchColumn();

            $onlineCount = 0;
            if ($this->hasTable('user_security_sessions')) {
                $cutoff = date('Y-m-d H:i:s', max(0, (int)strtotime("-{$query->onlineWindowMinutes} minutes")));
                $onlineStmt = $this->pdo->prepare("SELECT COUNT(DISTINCT s.user_id)
                                                    FROM user_security_sessions s
                                                    JOIN users u ON u.id = s.user_id AND u.deleted_at IS NULL AND u.is_active = 1
                                                    {$membershipJoin}
                                                    WHERE s.revoked_at IS NULL AND s.last_seen_at >= :cutoff {$membershipWhere}");
                $onlineStmt->execute([':cutoff' => $cutoff]);
                $onlineCount = (int)$onlineStmt->fetchColumn();
            }

            $latestMember = null;
            $latestStmt = $this->pdo->prepare("SELECT u.id, u.username, u.created_at
                                               FROM users u
                                               {$membershipJoin}
                                               WHERE u.deleted_at IS NULL AND u.is_active = 1 {$membershipWhere}
                                               ORDER BY u.created_at DESC
                                               LIMIT 1");
            $latestStmt->execute();
            $latestRow = $latestStmt->fetch();
            if (is_array($latestRow) && !empty($latestRow['username'])) {
                $latestMember = $latestRow;
            }

            return [
                'total_topics' => $totalTopics,
                'total_posts' => $totalPosts,
                'total_members' => $totalMembers,
                'online_members_count' => $onlineCount,
                'latest_member' => $latestMember,
            ];
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] fetchForumTotals failed: ' . $e->getMessage());
            return [
                'total_topics' => 0,
                'total_posts' => 0,
                'total_members' => 0,
                'online_members_count' => 0,
                'latest_member' => null,
            ];
        }
    }

    private function buildCategoryFilterSql(OverviewQuery $query, string $alias = 'c'): array
    {
        $mode = $query->categoryFilterMode;
        $ids = $query->categoryFilterIds;

        if (empty($ids) || $mode === 'all') {
            return ['', []];
        }

        $placeholders = [];
        $params = [];
        foreach ($ids as $idx => $id) {
            $pName = ':cat_id_' . $idx;
            $placeholders[] = $pName;
            $params[$pName] = (int)$id;
        }
        $inClause = implode(', ', $placeholders);

        if ($mode === 'whitelist') {
            return ["AND {$alias}.id IN ({$inClause})", $params];
        }

        if ($mode === 'blacklist') {
            return ["AND {$alias}.id NOT IN ({$inClause})", $params];
        }

        return ['', []];
    }

    private function buildTenantFilterSql(string $alias, ?int $tenantId): string
    {
        if ($tenantId === null) {
            return '';
        }

        return " AND ({$alias}.tenant_id = {$tenantId} OR {$alias}.tenant_id IS NULL)";
    }

    private function buildThreadVisibilitySql(string $alias): string
    {
        return $this->hasColumn('threads', 'is_private') ? "AND COALESCE({$alias}.is_private, 0) = 0" : '';
    }

    private function resolveTenantId(string $tenantKey): int
    {
        if (is_numeric($tenantKey)) {
            return (int)$tenantKey;
        }

        if ($tenantKey === 'default') {
            return 1;
        }

        try {
            if ($this->hasTable('tenants')) {
                $stmt = $this->pdo->prepare('SELECT id FROM tenants WHERE slug = :slug LIMIT 1');
                $stmt->execute([':slug' => $tenantKey]);
                $id = $stmt->fetchColumn();
                if ($id !== false && $id !== null) {
                    return (int)$id;
                }
            }
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] resolveTenantId failed: ' . $e->getMessage());
            return 1;
        }

        return 1;
    }

    private function hasTable(string $table): bool
    {
        try {
            $driver = $this->pdo instanceof PDO ? (string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';
            if ($driver === 'sqlite') {
                $stmt = $this->pdo->prepare("SELECT name FROM sqlite_master WHERE type = 'table' AND name = :t");
                $stmt->execute([':t' => $table]);
                return $stmt->fetchColumn() !== false;
            }
            $stmt = $this->pdo->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t');
            $stmt->execute([':t' => $table]);
            return $stmt->fetchColumn() !== false;
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] hasTable failed: ' . $e->getMessage());
            return false;
        }
    }

    private function hasColumn(string $table, string $column): bool
    {
        try {
            $driver = $this->pdo instanceof PDO ? (string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';
            if ($driver === 'sqlite') {
                $stmt = $this->pdo->query("PRAGMA table_info({$table})");
                if ($stmt === false) {
                    return false;
                }
                $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($cols as $col) {
                    if (is_array($col) && ($col['name'] ?? '') === $column) {
                        return true;
                    }
                }
                return false;
            }
            $stmt = $this->pdo->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c');
            $stmt->execute([':t' => $table, ':c' => $column]);
            return $stmt->fetchColumn() !== false;
        } catch (Throwable $e) {
            error_log('[DatabaseOverviewQueryPort] hasColumn failed: ' . $e->getMessage());
            return false;
        }
    }
}
