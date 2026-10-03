<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\Query\QueryBuilder;
use Throwable;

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
                'discovery_ratio' => 0.30, 'learn_from_behavior' => 0, 'revision' => 1,
                'followed_categories' => [], 'muted_categories' => [], 'muted_authors' => [], 'hidden_threads' => [],
            ];
        }

        $pref = $this->em->query('feed_preferences')->where('tenant_id', $tenantId)->where('user_id', $userId)->first();
        if (!$pref) {
            $now = date('Y-m-d H:i:s');
            $this->em->query('feed_preferences')->insert([
                'tenant_id' => $tenantId, 'user_id' => $userId, 'discovery_ratio' => 0.30,
                'learn_from_behavior' => 1, 'revision' => 1, 'updated_at' => $now,
            ]);
            $pref = ['discovery_ratio' => '0.30', 'learn_from_behavior' => 1, 'revision' => 1];
        }

        $targets = $this->em->query('feed_preference_targets')
            ->select('target_type', 'target_id', 'action')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->get();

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
            } elseif ($type === 'thread' && in_array($act, ['hide', 'not_interested'], true)) {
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

        $current = $this->getPreferences($tenantId, $userId);
        $ratio = isset($data['discovery_ratio']) ? max(0.10, min(0.50, (float)$data['discovery_ratio'])) : $current['discovery_ratio'];
        $learn = isset($data['learn_from_behavior']) ? ((bool)$data['learn_from_behavior'] ? 1 : 0) : ($current['learn_from_behavior'] ? 1 : 0);
        $nextRev = $current['revision'] + 1;
        $now = date('Y-m-d H:i:s');

        $this->em->getConnection()->transactional(function () use ($tenantId, $userId, $ratio, $learn, $nextRev, $now, $data): void {
            $this->em->query('feed_preferences')->where('tenant_id', $tenantId)->where('user_id', $userId)->update([
                'discovery_ratio' => $ratio, 'learn_from_behavior' => $learn, 'revision' => $nextRev, 'updated_at' => $now,
            ]);

            if (isset($data['followed_categories']) && is_array($data['followed_categories'])) {
                $this->em->query('feed_preference_targets')
                    ->where('tenant_id', $tenantId)
                    ->where('user_id', $userId)
                    ->where('target_type', 'category')
                    ->where('action', 'follow')
                    ->delete();

                $rows = [];
                foreach (array_unique(array_map('intval', $data['followed_categories'])) as $catId) {
                    if ($catId > 0) {
                        $rows[] = [
                            'tenant_id' => $tenantId, 'user_id' => $userId,
                            'target_type' => 'category', 'target_id' => $catId,
                            'action' => 'follow', 'created_at' => $now,
                        ];
                    }
                }
                if (!empty($rows)) {
                    $this->em->query('feed_preference_targets')->batchInsert($rows);
                }
            }
        });

        return $this->getPreferences($tenantId, $userId);
    }

    public function recordFeedback(string $tenantId, int $userId, string $action, string $targetType, int $targetId): bool
    {
        if ($userId <= 0 || $targetId <= 0) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $allowed = [
            'thread' => ['not_interested', 'hide'],
            'category' => ['mute'],
            'author' => ['mute'],
        ];
        if (!isset($allowed[$targetType]) || !in_array($action, $allowed[$targetType], true)) {
            return false;
        }

        $targetColumn = match ($targetType) {
            'thread' => 'thread_id',
            'category' => 'category_id',
            'author' => 'author_id',
        };

        $exists = $this->em->query('feed_topic_features')
            ->where('tenant_id', $tenantId)
            ->where($targetColumn, $targetId)
            ->count();

        if ($exists === 0) {
            return false;
        }

        $pref = $this->getPreferences($tenantId, $userId);
        $conn = $this->em->getConnection();
        $ownsTransaction = !$conn->inTransaction();
        if ($ownsTransaction) {
            $conn->beginTransaction();
        }

        try {
            $alreadyExists = $this->em->query('feed_preference_targets')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $userId)
                ->where('target_type', $targetType)
                ->where('target_id', $targetId)
                ->where('action', $action)
                ->count();

            if ($alreadyExists > 0) {
                if ($ownsTransaction) {
                    $conn->commit();
                }
                return true;
            }

            $this->em->query('feed_preference_targets')->insert([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'action' => $action,
                'created_at' => $now,
            ]);

            if ($action === 'not_interested' && $targetType === 'thread' && $pref['learn_from_behavior']) {
                $thread = $this->em->query('threads')->select('category_id')->where('id', $targetId)->first();
                $catId = (int)($thread['category_id'] ?? 0);
                if ($catId > 0) {
                    $this->adjustAffinity($tenantId, $userId, 'category', $catId, -2.0);
                }
            }

            $this->em->query('feed_preferences')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $userId)
                ->update([
                    'revision' => QueryBuilder::raw('revision + 1'),
                    'updated_at' => $now,
                ]);

            if ($ownsTransaction) {
                $conn->commit();
            }
        } catch (Throwable $e) {
            if ($ownsTransaction && $conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }

        return true;
    }

    public function adjustAffinity(string $tenantId, int $userId, string $affinityType, int $targetId, float $delta): void
    {
        if ($userId <= 0 || $targetId <= 0) {
            return;
        }

        $row = $this->em->query('feed_affinities')
            ->select('id', 'score', 'updated_at')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('affinity_type', $affinityType)
            ->where('target_id', $targetId)
            ->first();

        $now = date('Y-m-d H:i:s');
        if ($row) {
            $lastTime = strtotime((string)$row['updated_at']);
            $ageSeconds = max(0, time() - $lastTime);
            $decayFactor = exp(-$ageSeconds / (14 * 86400));
            $newScore = max(0.0, min(100.0, ((float)$row['score'] * $decayFactor) + $delta));

            $this->em->query('feed_affinities')
                ->where('id', (int)$row['id'])
                ->update(['score' => $newScore, 'updated_at' => $now]);
        } else {
            $newScore = max(0.0, min(100.0, $delta));
            $this->em->query('feed_affinities')->insert([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'affinity_type' => $affinityType,
                'target_id' => $targetId,
                'score' => $newScore,
                'updated_at' => $now,
            ]);
        }
    }

    public function resetLearning(string $tenantId, int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $this->em->query('feed_affinities')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->delete();

        $this->em->query('feed_events')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->delete();

        $this->em->query('feed_preferences')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->update([
                'revision' => QueryBuilder::raw('revision + 1'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
    }
}
