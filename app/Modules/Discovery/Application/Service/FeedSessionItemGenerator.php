<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Database\EntityManager;
use App\Database\MemoryPdo;
use PDO;

class FeedSessionItemGenerator
{
    public function generate(
        EntityManager $em,
        FeedScoringEngine $scoringEngine,
        FeedPreferenceService $preferenceService,
        array $session,
        int $batchLimit = 100
    ): void {
        $pdo = $em->getConnection()->getPdo();
        $sessionId = (string)$session['session_id'];
        $tenantId = (string)$session['tenant_id'];
        $userId = (int)$session['user_id'];
        $seed = (int)$session['seed'];

        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM feed_session_items WHERE session_id = ?');
        $cntStmt->execute([$sessionId]);
        if ((int)$cntStmt->fetchColumn() > 0) {
            return;
        }

        $prefs = $preferenceService->getPreferences($tenantId, $userId);
        $discoveryRatio = (float)($prefs['discovery_ratio'] ?? 0.30);
        $context = $this->buildContext($pdo, $tenantId, $userId, $prefs);

        $featStmt = $pdo->prepare('
            SELECT f.*, c.name as category_name 
            FROM feed_topic_features f
            JOIN categories c ON c.id = f.category_id
            WHERE f.tenant_id = ? AND c.is_active = 1
            LIMIT 500
        ');
        $featStmt->execute([$tenantId]);
        $candidates = $featStmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($candidates)) {
            return;
        }

        $validCandidates = $this->filterCandidates(
            $candidates,
            $prefs['hidden_threads'] ?? [],
            $prefs['muted_categories'] ?? [],
            $prefs['muted_authors'] ?? []
        );

        $scored = $this->scoreCandidates($scoringEngine, $validCandidates, $context, $seed);
        $totalWanted = min($batchLimit, count($validCandidates));
        $merged = $this->interleaveCandidates($sessionId, $scored, $discoveryRatio, $totalWanted);

        $this->saveItems($pdo, $merged);
    }

    private function buildContext(PDO|MemoryPdo $pdo, string $tenantId, int $userId, array $prefs): array
    {
        $affinities = [];
        if ($userId > 0 && $prefs['learn_from_behavior']) {
            $affStmt = $pdo->prepare('SELECT target_id, score FROM feed_affinities WHERE tenant_id = ? AND user_id = ? AND affinity_type = "category"');
            $affStmt->execute([$tenantId, $userId]);
            while ($row = $affStmt->fetch(PDO::FETCH_ASSOC)) {
                $affinities[(int)$row['target_id']] = (float)$row['score'];
            }
        }

        return [
            'learn_from_behavior' => $prefs['learn_from_behavior'],
            'followed_categories' => $prefs['followed_categories'],
            'category_affinities' => $affinities,
            'subscribed_authors' => [],
            'subscribed_threads' => [],
        ];
    }

    private function filterCandidates(
        array $candidates,
        array $hiddenThreads,
        array $mutedCategories,
        array $mutedAuthors
    ): array {
        $validCandidates = [];
        foreach ($candidates as $cand) {
            $tId = (int)$cand['thread_id'];
            $cId = (int)$cand['category_id'];
            $aId = (int)$cand['author_id'];

            if (in_array($tId, $hiddenThreads, true)) {
                continue;
            }
            if (in_array($cId, $mutedCategories, true)) {
                continue;
            }
            if (in_array($aId, $mutedAuthors, true)) {
                continue;
            }

            $validCandidates[] = $cand;
        }

        return empty($validCandidates) ? $candidates : $validCandidates;
    }

    private function scoreCandidates(
        FeedScoringEngine $scoringEngine,
        array $candidates,
        array $context,
        int $seed
    ): array {
        $scored = [];
        foreach ($candidates as $cand) {
            $cand['_score'] = $scoringEngine->calculateScore($cand, $context);
            $cand['_disc_hash'] = crc32($cand['thread_id'] . '_' . $seed . '_' . $cand['random_key']);
            $scored[] = $cand;
        }

        return $scored;
    }

    private function interleaveCandidates(
        string $sessionId,
        array $scored,
        float $discoveryRatio,
        int $totalWanted
    ): array {
        $relevantPool = $scored;
        usort($relevantPool, static fn($a, $b) => $b['_score'] <=> $a['_score']);

        $discoveryPool = $scored;
        usort($discoveryPool, static fn($a, $b) => $a['_disc_hash'] <=> $b['_disc_hash']);

        $merged = [];
        $usedThreadIds = [];
        $pageAuthorCounts = [];
        $pageCategoryCounts = [];
        $lastAuthorId = 0;
        $rank = 1;
        $pageSize = 20;
        $relIdx = 0;
        $discIdx = 0;

        for ($i = 0; $i < $totalWanted; $i++) {
            $pageSlot = $i % $pageSize;
            if ($pageSlot === 0) {
                $pageAuthorCounts = [];
                $pageCategoryCounts = [];
                $lastAuthorId = 0;
            }

            $isDiscoverySlot = ($pageSlot % 3 === 2) && ((float)($merged ? ($i * $discoveryRatio) : 0) >= 0);
            $chosen = null;
            $chosenReason = 'relevant';
            $isDisc = 0;

            if ($isDiscoverySlot) {
                while ($discIdx < count($discoveryPool)) {
                    $cand = $discoveryPool[$discIdx++];
                    $tId = (int)$cand['thread_id'];
                    $aId = (int)$cand['author_id'];
                    $cId = (int)$cand['category_id'];

                    if (isset($usedThreadIds[$tId])) {
                        continue;
                    }
                    if ($aId === $lastAuthorId && count($discoveryPool) > 10) {
                        continue;
                    }
                    if (($pageAuthorCounts[$aId] ?? 0) >= 2 && count($discoveryPool) > 10) {
                        continue;
                    }
                    if (($pageCategoryCounts[$cId] ?? 0) >= 6 && count($discoveryPool) > 10) {
                        continue;
                    }

                    $chosen = $cand;
                    $chosenReason = 'discovery';
                    $isDisc = 1;
                    break;
                }
            }

            if ($chosen === null) {
                while ($relIdx < count($relevantPool)) {
                    $cand = $relevantPool[$relIdx++];
                    $tId = (int)$cand['thread_id'];
                    $aId = (int)$cand['author_id'];
                    $cId = (int)$cand['category_id'];

                    if (isset($usedThreadIds[$tId])) {
                        continue;
                    }
                    if ($aId === $lastAuthorId && count($relevantPool) > 10) {
                        continue;
                    }
                    if (($pageAuthorCounts[$aId] ?? 0) >= 2 && count($relevantPool) > 10) {
                        continue;
                    }
                    if (($pageCategoryCounts[$cId] ?? 0) >= 6 && count($relevantPool) > 10) {
                        continue;
                    }

                    $chosen = $cand;
                    $chosenReason = ($cand['_score'] > 0.6) ? 'recommended' : 'popular';
                    $isDisc = 0;
                    break;
                }
            }

            if ($chosen === null) {
                foreach ($scored as $cand) {
                    $tId = (int)$cand['thread_id'];
                    if (!isset($usedThreadIds[$tId])) {
                        $chosen = $cand;
                        $chosenReason = 'explore';
                        $isDisc = 1;
                        break;
                    }
                }
            }

            if ($chosen === null) {
                break;
            }

            $tId = (int)$chosen['thread_id'];
            $aId = (int)$chosen['author_id'];
            $cId = (int)$chosen['category_id'];

            $usedThreadIds[$tId] = true;
            $lastAuthorId = $aId;
            $pageAuthorCounts[$aId] = ($pageAuthorCounts[$aId] ?? 0) + 1;
            $pageCategoryCounts[$cId] = ($pageCategoryCounts[$cId] ?? 0) + 1;

            $merged[] = [
                'session_id' => $sessionId,
                'rank_position' => $rank++,
                'thread_id' => $tId,
                'is_discovery' => $isDisc,
                'reason_code' => $chosenReason,
            ];
        }

        return $merged;
    }

    private function saveItems(PDO|MemoryPdo $pdo, array $merged): void
    {
        $ins = $pdo->prepare('
            INSERT INTO feed_session_items (session_id, rank_position, thread_id, is_discovery, reason_code, created_at)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $now = date('Y-m-d H:i:s');
        foreach ($merged as $item) {
            $ins->execute([
                $item['session_id'],
                $item['rank_position'],
                $item['thread_id'],
                $item['is_discovery'],
                $item['reason_code'],
                $now,
            ]);
        }
    }
}
