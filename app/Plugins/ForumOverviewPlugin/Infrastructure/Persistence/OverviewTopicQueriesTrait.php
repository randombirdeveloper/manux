<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence;

use App\Plugins\ForumOverviewPlugin\DTO\OverviewQuery;
use PDO;
use Throwable;

trait OverviewTopicQueriesTrait
{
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
            $params = array_merge($catParams, [
                ':period_date1' => $periodDate,
                ':period_date2' => $periodDate,
            ]);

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
                      AND (t.created_at >= :period_date1 OR p.created_at >= :period_date2)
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
}
