<?php

declare(strict_types=1);

namespace App\Services;

use App\Infrastructure\Persistence\DatabaseAdvancedPollRepository;

final class InstantRunoffTallyService
{
    private DatabaseAdvancedPollRepository $repository;

    public function __construct(?DatabaseAdvancedPollRepository $repository = null)
    {
        $this->repository = $repository ?? (function_exists('app') && app()->has(DatabaseAdvancedPollRepository::class) ? app(DatabaseAdvancedPollRepository::class) : new DatabaseAdvancedPollRepository());
    }

    public function castRankedVote(int $userId, int $pollId, array $rankedOptionIds, string $tenantId = 'default'): bool
    {
        if (empty($rankedOptionIds)) {
            throw new \InvalidArgumentException('validation.min');
        }

        $this->repository->deleteRankedVotes($pollId, $userId, $tenantId);
        $now = date('Y-m-d H:i:s');
        $rank = 1;

        foreach ($rankedOptionIds as $optId) {
            $this->repository->insertRankedVote($tenantId, $pollId, $userId, (int)$optId, $rank++, $now);
        }

        return true;
    }

    public function getRankedBallots(int $pollId, string $tenantId = 'default'): array
    {
        $rows = $this->repository->getRankedVotes($pollId, $tenantId);
        $ballots = [];
        foreach ($rows as $row) {
            $uId = (int)$row['user_id'];
            $r = (int)$row['rank_order'];
            $optId = (int)$row['option_id'];
            $ballots[$uId][$r] = $optId;
        }

        return $ballots;
    }

    public function tallyPoll(int $pollId, array $optionIds, string $tenantId = 'default'): array
    {
        $ballots = $this->getRankedBallots($pollId, $tenantId);
        return $this->tally($ballots, $optionIds);
    }

    public function tally(array $ballots, array $optionIds): array
    {
        if (empty($ballots) || empty($optionIds)) {
            return [
                'winner_id' => !empty($optionIds) ? $optionIds[0] : null,
                'rounds' => [],
            ];
        }

        $activeOptions = array_values(array_unique($optionIds));
        $cleanedBallots = [];

        foreach ($ballots as $userId => $rankedList) {
            ksort($rankedList);
            $preferences = [];
            foreach ($rankedList as $rank => $optId) {
                if (in_array($optId, $activeOptions, true) && !in_array($optId, $preferences, true)) {
                    $preferences[] = $optId;
                }
            }
            if (!empty($preferences)) {
                $cleanedBallots[] = $preferences;
            }
        }

        $rounds = [];
        $roundNumber = 1;
        $winnerId = null;

        while (!empty($activeOptions)) {
            if (count($activeOptions) === 1) {
                $winnerId = $activeOptions[0];
                $rounds[] = [
                    'round' => $roundNumber,
                    'vote_counts' => [$winnerId => count($cleanedBallots)],
                    'eliminated' => null,
                ];
                break;
            }

            $counts = array_fill_keys($activeOptions, 0);
            $validBallotsCount = 0;

            foreach ($cleanedBallots as $ballot) {
                foreach ($ballot as $choice) {
                    if (in_array($choice, $activeOptions, true)) {
                        $counts[$choice]++;
                        $validBallotsCount++;
                        break;
                    }
                }
            }

            $majorityThreshold = $validBallotsCount / 2.0;
            $maxVotes = -1;
            $maxOption = null;

            foreach ($counts as $opt => $count) {
                if ($count > $maxVotes) {
                    $maxVotes = $count;
                    $maxOption = $opt;
                }
            }

            if ($maxVotes > $majorityThreshold && $maxOption !== null) {
                $winnerId = $maxOption;
                $rounds[] = [
                    'round' => $roundNumber,
                    'vote_counts' => $counts,
                    'eliminated' => null,
                ];
                break;
            }

            $minVotes = PHP_INT_MAX;
            $minOption = null;
            foreach ($counts as $opt => $count) {
                if ($count < $minVotes) {
                    $minVotes = $count;
                    $minOption = $opt;
                }
            }

            $rounds[] = [
                'round' => $roundNumber,
                'vote_counts' => $counts,
                'eliminated' => $minOption,
            ];

            if ($minOption !== null) {
                $activeOptions = array_values(array_filter($activeOptions, static fn (int $o): bool => $o !== $minOption));
            } else {
                break;
            }

            $roundNumber++;
        }

        return [
            'winner_id' => $winnerId,
            'rounds' => $rounds,
        ];
    }
}
