<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Database\Connection;
use App\Database\EntityManager;

class FeedPreferenceService
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityManager::class)
            ? app(EntityManager::class)
            : new EntityManager(new Connection()));
    }

    public function getPreferences(string $tenantId, int $userId): array
    {
        if ($userId <= 0) {
            return [
                'discovery_ratio' => 0.30,
                'learn_from_behavior' => 0,
                'revision' => 1,
                'followed_categories' => [],
                'muted_categories' => [],
                'muted_authors' => [],
                'hidden_threads' => [],
            ];
        }

        $pdo = $this->em->getConnection()->getPdo();
        $stmt = $pdo->prepare('SELECT * FROM feed_preferences WHERE tenant_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$tenantId, $userId]);
        $pref = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$pref) {
            $now = date('Y-m-d H:i:s');
            $ins = $pdo->prepare('
                INSERT INTO feed_preferences (tenant_id, user_id, discovery_ratio, learn_from_behavior, revision, updated_at)
                VALUES (?, ?, 0.30, 1, 1, ?)
            ');
            $ins->execute([$tenantId, $userId, $now]);
            $pref = [
                'discovery_ratio' => '0.30',
                'learn_from_behavior' => 1,
                'revision' => 1,
            ];
        }

        
        $tgtStmt = $pdo->prepare('SELECT target_type, target_id, action FROM feed_preference_targets WHERE tenant_id = ? AND user_id = ?');
        $tgtStmt->execute([$tenantId, $userId]);
        $targets = $tgtStmt->fetchAll(\PDO::FETCH_ASSOC);

        $followedCategories = [];
        $mutedCategories = [];
        $mutedAuthors = [];
        $hiddenThreads = [];

        foreach ($targets as $t) {
            $type = (string)$t['target_type'];
            $id = (int)$t['target_id'];
            $act = (string)$t['action'];

            if ($type === 'category') {
                if ($act === 'follow') {
                    $followedCategories[] = $id;
                } elseif ($act === 'mute') {
                    $mutedCategories[] = $id;
                }
            } elseif ($type === 'author' && $act === 'mute') {
                $mutedAuthors[] = $id;
            } elseif ($type === 'thread' && $act === 'hide') {
                $hiddenThreads[] = $id;
            }
        }

        return [
            'discovery_ratio' => (float)$pref['discovery_ratio'],
            'learn_from_behavior' => (bool)$pref['learn_from_behavior'],
            'revision' => (int)$pref['revision'],
            'followed_categories' => $followedCategories,
            'muted_categories' => $mutedCategories,
            'muted_authors' => $mutedAuthors,
            'hidden_threads' => $hiddenThreads,
        ];
    }

    public function updatePreferences(string $tenantId, int $userId, array $data): array
    {
        if ($userId <= 0) {
            return $this->getPreferences($tenantId, $userId);
        }

        $pdo = $this->em->getConnection()->getPdo();
        $current = $this->getPreferences($tenantId, $userId);

        $ratio = isset($data['discovery_ratio']) ? max(0.10, min(0.50, (float)$data['discovery_ratio'])) : $current['discovery_ratio'];
        $learn = isset($data['learn_from_behavior']) ? ((bool)$data['learn_from_behavior'] ? 1 : 0) : ($current['learn_from_behavior'] ? 1 : 0);
        $nextRev = $current['revision'] + 1;
        $now = date('Y-m-d H:i:s');

        $upd = $pdo->prepare('
            UPDATE feed_preferences 
            SET discovery_ratio = ?, learn_from_behavior = ?, revision = ?, updated_at = ?
            WHERE tenant_id = ? AND user_id = ?
        ');
        $upd->execute([$ratio, $learn, $nextRev, $now, $tenantId, $userId]);

        
        if (isset($data['followed_categories']) && is_array($data['followed_categories'])) {
            $del = $pdo->prepare('DELETE FROM feed_preference_targets WHERE tenant_id = ? AND user_id = ? AND target_type = "category" AND action = "follow"');
            $del->execute([$tenantId, $userId]);
            $ins = $pdo->prepare('INSERT INTO feed_preference_targets (tenant_id, user_id, target_type, target_id, action, created_at) VALUES (?, ?, "category", ?, "follow", ?)');
            foreach ($data['followed_categories'] as $catId) {
                if ((int)$catId > 0) {
                    $ins->execute([$tenantId, $userId, (int)$catId, $now]);
                }
            }
        }

        return $this->getPreferences($tenantId, $userId);
    }

    public function recordFeedback(string $tenantId, int $userId, string $action, string $targetType, int $targetId): void
    {
        if ($userId <= 0 || $targetId <= 0) {
            return;
        }

        $pdo = $this->em->getConnection()->getPdo();
        $now = date('Y-m-d H:i:s');

        
        $ins = $pdo->prepare('
            INSERT INTO feed_preference_targets (tenant_id, user_id, target_type, target_id, action, created_at)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([$tenantId, $userId, $targetType, $targetId, $action, $now]);

        
        if ($action === 'not_interested' && $targetType === 'thread') {
            $pref = $this->getPreferences($tenantId, $userId);
            if ($pref['learn_from_behavior']) {
                $catStmt = $pdo->prepare('SELECT category_id FROM threads WHERE id = ? LIMIT 1');
                $catStmt->execute([$targetId]);
                $catId = (int)$catStmt->fetchColumn();
                if ($catId > 0) {
                    $this->adjustAffinity($tenantId, $userId, 'category', $catId, -2.0);
                }
            }
        }
    }

    public function adjustAffinity(string $tenantId, int $userId, string $affinityType, int $targetId, float $delta): void
    {
        if ($userId <= 0 || $targetId <= 0) {
            return;
        }

        $pdo = $this->em->getConnection()->getPdo();
        $stmt = $pdo->prepare('SELECT id, score, updated_at FROM feed_affinities WHERE tenant_id = ? AND user_id = ? AND affinity_type = ? AND target_id = ? LIMIT 1');
        $stmt->execute([$tenantId, $userId, $affinityType, $targetId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        $now = date('Y-m-d H:i:s');
        if ($row) {
            
            $lastTime = strtotime((string)$row['updated_at']);
            $ageSeconds = max(0, time() - $lastTime);
            $decayFactor = exp(-$ageSeconds / (14 * 86400));
            $newScore = max(0.0, min(100.0, ((float)$row['score'] * $decayFactor) + $delta));

            $upd = $pdo->prepare('UPDATE feed_affinities SET score = ?, updated_at = ? WHERE id = ?');
            $upd->execute([$newScore, $now, (int)$row['id']]);
        } else {
            $newScore = max(0.0, min(100.0, $delta));
            $ins = $pdo->prepare('INSERT INTO feed_affinities (tenant_id, user_id, affinity_type, target_id, score, updated_at) VALUES (?, ?, ?, ?, ?, ?)');
            $ins->execute([$tenantId, $userId, $affinityType, $targetId, $newScore, $now]);
        }
    }

    public function resetLearning(string $tenantId, int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $pdo = $this->em->getConnection()->getPdo();
        $del = $pdo->prepare('DELETE FROM feed_affinities WHERE tenant_id = ? AND user_id = ?');
        $del->execute([$tenantId, $userId]);

        $delEvents = $pdo->prepare('DELETE FROM feed_events WHERE tenant_id = ? AND user_id = ?');
        $delEvents->execute([$tenantId, $userId]);

        
        $upd = $pdo->prepare('UPDATE feed_preferences SET revision = revision + 1, updated_at = ? WHERE tenant_id = ? AND user_id = ?');
        $upd->execute([date('Y-m-d H:i:s'), $tenantId, $userId]);
    }
}
