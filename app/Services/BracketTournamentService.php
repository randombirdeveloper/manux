<?php

declare(strict_types=1);

namespace App\Services;

use App\Infrastructure\Persistence\DatabaseAdvancedPollRepository;

final class BracketTournamentService
{
    private DatabaseAdvancedPollRepository $repository;

    public function __construct(?DatabaseAdvancedPollRepository $repository = null)
    {
        $this->repository = $repository ?? (function_exists('app') && app()->has(DatabaseAdvancedPollRepository::class) ? app(DatabaseAdvancedPollRepository::class) : new DatabaseAdvancedPollRepository());
    }

    public function createBracket(int $pollId, array $participantOptionIds, string $tenantId = 'default'): array
    {
        $count = count($participantOptionIds);
        if ($count < 2) {
            throw new \InvalidArgumentException('validation.min');
        }

        $now = date('Y-m-d H:i:s');
        $matches = [];
        $matchNumber = 1;

        for ($i = 0; $i < $count; $i += 2) {
            $optA = (int)$participantOptionIds[$i];
            $optB = isset($participantOptionIds[$i + 1]) ? (int)$participantOptionIds[$i + 1] : $optA;

            $id = $this->repository->insertBracketMatch($tenantId, $pollId, 1, $matchNumber, $optA, $optB, $now);

            $matches[] = [
                'id' => $id,
                'round_number' => 1,
                'match_number' => $matchNumber,
                'option_a_id' => $optA,
                'option_b_id' => $optB,
            ];
            $matchNumber++;
        }

        return [
            'poll_id' => $pollId,
            'round_1_matches' => $matches,
        ];
    }

    public function getBracketMatches(int $pollId, string $tenantId = 'default'): array
    {
        return $this->repository->getBracketMatches($pollId, $tenantId);
    }

    public function voteMatch(int $matchId, int $optionId, string $tenantId = 'default'): array
    {
        $match = $this->repository->findBracketMatch($matchId, $tenantId);

        if ($match === null) {
            throw new \InvalidArgumentException('errors.not_found');
        }

        $optA = (int)$match['option_a_id'];
        $optB = (int)$match['option_b_id'];

        if ($optionId === $optA) {
            $this->repository->incrementVoteA($matchId);
        } elseif ($optionId === $optB) {
            $this->repository->incrementVoteB($matchId);
        } else {
            throw new \InvalidArgumentException('validation.in');
        }

        $counts = $this->repository->getMatchVotes($matchId);

        return [
            'match_id' => $matchId,
            'votes_a' => (int)($counts['votes_a'] ?? 0),
            'votes_b' => (int)($counts['votes_b'] ?? 0),
        ];
    }

    public function advanceWinner(int $matchId, int $winnerId, string $tenantId = 'default'): bool
    {
        return $this->repository->setBracketWinner($matchId, $winnerId, $tenantId);
    }
}
