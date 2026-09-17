<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence;

use App\Plugins\ForumOverviewPlugin\DTO\OverviewQuery;
use PDO;
use Throwable;

trait OverviewMemberQueriesTrait
{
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
}
