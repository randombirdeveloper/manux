<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Database\EntityManager;
use App\Database\Query\QueryBuilder;
use App\Modules\Discovery\Infrastructure\Persistence\ForumFeedSource;
use App\Plugins\BlogPlugin\Infrastructure\Persistence\BlogFeedSourceAdapter;

class FeedSessionItemGenerator
{
    private FeedCandidateInterleaver $interleaver;
    private ?FeedSourceRegistry $sourceRegistry = null;

    public function __construct(
        ?FeedCandidateInterleaver $interleaver = null,
        ?FeedSourceRegistry $sourceRegistry = null
    ) {
        $this->interleaver = $interleaver ?? new FeedCandidateInterleaver();
        $this->sourceRegistry = $sourceRegistry;
    }

    public function getSourceRegistry(EntityManager $em): FeedSourceRegistry
    {
        if ($this->sourceRegistry !== null) {
            return $this->sourceRegistry;
        }

        $registry = new FeedSourceRegistry();
        $registry->register(new ForumFeedSource($em));

        if (class_exists(BlogFeedSourceAdapter::class)) {
            $registry->register(new BlogFeedSourceAdapter($em));
        }

        return $registry;
    }

    public function generate(
        EntityManager $em,
        FeedScoringEngine $scoringEngine,
        FeedPreferenceService $preferenceService,
        array $session,
        int $batchLimit = 100,
        int $currentRank = 0
    ): void {
        $conn = $em->getConnection();
        $sessionId = (string)$session['session_id'];
        $tenantId = (string)($session['tenant_id'] ?? 'default');
        $userId = (int)($session['user_id'] ?? 0);
        $seed = (int)($session['seed'] ?? 0);
        $source = (string)($session['source'] ?? 'all');
        $sort = (string)($session['sort'] ?? 'for_you');

        $ownsTransaction = !$conn->inTransaction();
        if ($ownsTransaction) {
            $conn->beginTransaction();
        }

        try {
            $em->query('feed_sessions')
                ->where('session_id', $sessionId)
                ->update(['expires_at' => QueryBuilder::raw('expires_at')]);

            $hasContentType = false;
            try {
                $em->query('feed_session_items')->select('content_type')->limit(0)->get();
                $hasContentType = true;
            } catch (\Throwable) {
                $hasContentType = false;
            }

            $qb = $em->query('feed_session_items')
                ->where('session_id', $sessionId)
                ->orderBy('rank_position', 'ASC');

            if ($hasContentType) {
                $qb->select('content_type', 'content_id', 'thread_id', 'rank_position');
            } else {
                $qb->select('thread_id', 'rank_position');
            }

            $existingRows = $qb->get();

            $alreadyUsedKeys = [];
            $maxRank = 0;
            $itemsAheadCount = 0;
            foreach ($existingRows as $er) {
                $cType = (string)($er['content_type'] ?? 'thread');
                $cId = (int)($er['content_id'] ?? ($er['thread_id'] ?? 0));
                $alreadyUsedKeys["{$cType}:{$cId}"] = true;
                $rankPos = (int)$er['rank_position'];
                if ($rankPos > $maxRank) {
                    $maxRank = $rankPos;
                }
                if ($rankPos > $currentRank) {
                    $itemsAheadCount++;
                }
            }

            if ($itemsAheadCount >= $batchLimit) {
                if ($ownsTransaction) {
                    $conn->commit();
                }
                return;
            }

            $registry = $this->getSourceRegistry($em);
            $candidates = [];

            if ($source === 'all') {
                foreach ($registry->getAvailableSources() as $src) {
                    $srcCandidates = $src->fetchCandidates($tenantId, 500, ['sort' => $sort]);
                    $candidates = array_merge($candidates, $srcCandidates);
                }
            } else {
                $src = $registry->get($source);
                if ($src !== null && $src->isAvailable()) {
                    $candidates = $src->fetchCandidates($tenantId, 500, ['sort' => $sort]);
                }
            }

            if (empty($candidates)) {
                if ($ownsTransaction) {
                    $conn->commit();
                }
                return;
            }

            $prefs = $preferenceService->getPreferences($tenantId, $userId);
            $discoveryRatio = (float)($prefs['discovery_ratio'] ?? 0.30);
            $context = $this->buildContext($em, $tenantId, $userId, $prefs);

            $validCandidates = $this->interleaver->filterCandidates(
                $candidates,
                $prefs['hidden_threads'] ?? [],
                $prefs['muted_categories'] ?? [],
                $prefs['muted_authors'] ?? [],
                $alreadyUsedKeys
            );

            if (empty($validCandidates)) {
                if ($ownsTransaction) {
                    $conn->commit();
                }
                return;
            }

            $scored = $this->interleaver->scoreCandidates($scoringEngine, $validCandidates, $context, $seed, $sort);
            $needed = max(1, $batchLimit - $itemsAheadCount);
            $totalWanted = min($needed, count($validCandidates));
            $startRank = $maxRank + 1;
            $merged = $this->interleaver->interleaveCandidates(
                $sessionId,
                $scored,
                $discoveryRatio,
                $totalWanted,
                $startRank,
                $sort
            );

            $this->saveItems($em, $merged, $hasContentType);
            if ($ownsTransaction) {
                $conn->commit();
            }
        } catch (\Throwable $e) {
            if ($ownsTransaction && $conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }
    }

    private function buildContext(EntityManager $em, string $tenantId, int $userId, array $prefs): array
    {
        $affinities = [];
        if ($userId > 0 && !empty($prefs['learn_from_behavior'])) {
            $rows = $em->query('feed_affinities')
                ->select('target_id', 'score')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $userId)
                ->where('affinity_type', 'category')
                ->get();

            foreach ($rows as $row) {
                $affinities[(int)$row['target_id']] = (float)$row['score'];
            }
        }

        return [
            'learn_from_behavior' => !empty($prefs['learn_from_behavior']),
            'followed_categories' => $prefs['followed_categories'] ?? [],
            'category_affinities' => $affinities,
            'subscribed_authors' => [],
            'subscribed_threads' => [],
        ];
    }

    private function saveItems(EntityManager $em, array $merged, bool $hasContentType): void
    {
        $now = date('Y-m-d H:i:s');
        $rowsToInsert = [];

        foreach ($merged as $item) {
            $row = [
                'session_id' => $item['session_id'],
                'rank_position' => $item['rank_position'],
                'thread_id' => $item['thread_id'],
                'is_discovery' => $item['is_discovery'],
                'reason_code' => $item['reason_code'],
                'created_at' => $now,
            ];
            if ($hasContentType) {
                $row['content_type'] = $item['content_type'];
                $row['content_id'] = $item['content_id'];
            }
            $rowsToInsert[] = $row;
        }

        if (!empty($rowsToInsert)) {
            $em->query('feed_session_items')->batchInsert($rowsToInsert);
        }
    }
}
