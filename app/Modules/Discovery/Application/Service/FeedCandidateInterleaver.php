<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Modules\Discovery\Domain\Enums\FeedSortMode;

class FeedCandidateInterleaver
{
    public function filterCandidates(
        array $candidates,
        array $hiddenThreads,
        array $mutedCategories,
        array $mutedAuthors,
        array $alreadyUsedKeys = []
    ): array {
        $validCandidates = [];
        foreach ($candidates as $cand) {
            $type = (string)($cand['content_type'] ?? 'thread');
            $cId = (int)($cand['content_id'] ?? ($cand['thread_id'] ?? 0));
            $tId = (int)($cand['thread_id'] ?? 0);
            $catId = (int)($cand['category_id'] ?? 0);
            $aId = (int)($cand['author_id'] ?? 0);
            $key = "{$type}:{$cId}";

            if (isset($alreadyUsedKeys[$key])) {
                continue;
            }
            if ($type === 'thread' && in_array($tId, $hiddenThreads, true)) {
                continue;
            }
            if ($catId > 0 && in_array($catId, $mutedCategories, true)) {
                continue;
            }
            if ($aId > 0 && in_array($aId, $mutedAuthors, true)) {
                continue;
            }

            $validCandidates[] = $cand;
        }

        return $validCandidates;
    }

    public function scoreCandidates(
        FeedScoringEngine $scoringEngine,
        array $candidates,
        array $context,
        int $seed,
        string $sort = FeedSortMode::FOR_YOU->value
    ): array {
        $sortMode = FeedSortMode::fromOrDefault($sort);
        $scored = [];
        foreach ($candidates as $cand) {
            $type = (string)($cand['content_type'] ?? 'thread');
            $cId = (int)($cand['content_id'] ?? ($cand['thread_id'] ?? 0));

            if ($sortMode === FeedSortMode::LATEST) {
                $cand['_score'] = strtotime((string)($cand['created_at'] ?? 'now')) ?: 0;
            } elseif ($sortMode === FeedSortMode::POPULAR) {
                $cand['_score'] = ((int)($cand['reply_count'] ?? 0) * 3) + ((int)($cand['view_count'] ?? 0));
            } else {
                $cand['_score'] = $scoringEngine->calculateScore($cand, $context);
            }

            $cand['_disc_hash'] = crc32($type . '_' . $cId . '_' . $seed . '_' . ($cand['random_key'] ?? 0));
            $scored[] = $cand;
        }

        return $scored;
    }

    public function interleaveCandidates(
        string $sessionId,
        array $scored,
        float $discoveryRatio,
        int $totalWanted,
        int $startRank = 1,
        string $sort = FeedSortMode::FOR_YOU->value
    ): array {
        $sortMode = FeedSortMode::fromOrDefault($sort);
        $relevantPool = $scored;
        usort($relevantPool, static fn ($a, $b) => $b['_score'] <=> $a['_score']);

        $discoveryPool = $scored;
        usort($discoveryPool, static fn ($a, $b) => $a['_disc_hash'] <=> $b['_disc_hash']);

        $merged = [];
        $usedKeys = [];
        $pageAuthorCounts = [];
        $pageCategoryCounts = [];
        $lastAuthorId = 0;
        $rank = $startRank;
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

            $isDiscoverySlot = ($sortMode === FeedSortMode::FOR_YOU)
                && ((int)floor(($pageSlot + 1) * $discoveryRatio) > (int)floor($pageSlot * $discoveryRatio));
            $chosen = null;
            $chosenReason = 'relevant';
            $isDisc = 0;

            if ($isDiscoverySlot) {
                while ($discIdx < count($discoveryPool)) {
                    $cand = $discoveryPool[$discIdx++];
                    $type = (string)($cand['content_type'] ?? 'thread');
                    $cId = (int)($cand['content_id'] ?? ($cand['thread_id'] ?? 0));
                    $key = "{$type}:{$cId}";
                    $aId = (int)$cand['author_id'];
                    $catId = (int)$cand['category_id'];

                    if (isset($usedKeys[$key])) {
                        continue;
                    }
                    if ($aId === $lastAuthorId && count($discoveryPool) > 10) {
                        continue;
                    }
                    if (($pageAuthorCounts[$aId] ?? 0) >= 2 && count($discoveryPool) > 10) {
                        continue;
                    }
                    if ($catId > 0 && ($pageCategoryCounts[$catId] ?? 0) >= 6 && count($discoveryPool) > 10) {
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
                    $type = (string)($cand['content_type'] ?? 'thread');
                    $cId = (int)($cand['content_id'] ?? ($cand['thread_id'] ?? 0));
                    $key = "{$type}:{$cId}";
                    $aId = (int)$cand['author_id'];
                    $catId = (int)$cand['category_id'];

                    if (isset($usedKeys[$key])) {
                        continue;
                    }
                    if ($aId === $lastAuthorId && count($relevantPool) > 10) {
                        continue;
                    }
                    if (($pageAuthorCounts[$aId] ?? 0) >= 2 && count($relevantPool) > 10) {
                        continue;
                    }
                    if ($catId > 0 && ($pageCategoryCounts[$catId] ?? 0) >= 6 && count($relevantPool) > 10) {
                        continue;
                    }

                    $chosen = $cand;
                    if ($sortMode === FeedSortMode::LATEST) {
                        $chosenReason = 'explore';
                    } elseif ($sortMode === FeedSortMode::POPULAR) {
                        $chosenReason = 'popular';
                    } else {
                        $chosenReason = ($cand['_score'] > 0.6) ? 'recommended' : 'popular';
                    }
                    $isDisc = 0;
                    break;
                }
            }

            if ($chosen === null) {
                foreach ($scored as $cand) {
                    $type = (string)($cand['content_type'] ?? 'thread');
                    $cId = (int)($cand['content_id'] ?? ($cand['thread_id'] ?? 0));
                    $key = "{$type}:{$cId}";
                    if (!isset($usedKeys[$key])) {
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

            $type = (string)($chosen['content_type'] ?? 'thread');
            $cId = (int)($chosen['content_id'] ?? ($chosen['thread_id'] ?? 0));
            $tId = (int)($chosen['thread_id'] ?? ($type === 'thread' ? $cId : 0));
            $key = "{$type}:{$cId}";
            $aId = (int)$chosen['author_id'];
            $catId = (int)$chosen['category_id'];

            $usedKeys[$key] = true;
            $lastAuthorId = $aId;
            $pageAuthorCounts[$aId] = ($pageAuthorCounts[$aId] ?? 0) + 1;
            if ($catId > 0) {
                $pageCategoryCounts[$catId] = ($pageCategoryCounts[$catId] ?? 0) + 1;
            }

            $merged[] = [
                'session_id' => $sessionId,
                'rank_position' => $rank++,
                'content_type' => $type,
                'content_id' => $cId,
                'thread_id' => $tId,
                'is_discovery' => $isDisc,
                'reason_code' => $chosenReason,
            ];
        }

        return $merged;
    }
}
