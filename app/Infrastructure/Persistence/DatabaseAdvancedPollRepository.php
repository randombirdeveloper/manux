<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;

final class DatabaseAdvancedPollRepository
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function deleteRankedVotes(int $pollId, int $userId, string $tenantId): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('poll_ranked_votes')
            ->where('poll_id', $pollId)
            ->where('user_id', $userId)
            ->where('tenant_id', $tenantId)
            ->delete();

        return $affected >= 0;
    }

    public function insertRankedVote(string $tenantId, int $pollId, int $userId, int $optionId, int $rankOrder, string $createdAt): bool
    {
        return (new QueryBuilder($this->connection))
            ->table('poll_ranked_votes')
            ->insert([
                'tenant_id' => $tenantId,
                'poll_id' => $pollId,
                'user_id' => $userId,
                'option_id' => $optionId,
                'rank_order' => $rankOrder,
                'created_at' => $createdAt,
            ]);
    }

    public function getRankedVotes(int $pollId, string $tenantId): array
    {
        return (new QueryBuilder($this->connection))
            ->table('poll_ranked_votes')
            ->select('user_id', 'option_id', 'rank_order')
            ->where('poll_id', $pollId)
            ->where('tenant_id', $tenantId)
            ->orderBy('user_id', 'ASC')
            ->orderBy('rank_order', 'ASC')
            ->get();
    }

    public function hasUserPrediction(string $tenantId, int $pollId, int $userId): bool
    {
        $row = (new QueryBuilder($this->connection))
            ->table('poll_predictions')
            ->select('id')
            ->where('tenant_id', $tenantId)
            ->where('poll_id', $pollId)
            ->where('user_id', $userId)
            ->first();

        return $row !== null;
    }

    public function deductUserPointsIfPresent(int $userId, int $points): bool
    {
        if ($userId <= 0 || $points <= 0) {
            return false;
        }

        try {
            $row = (new QueryBuilder($this->connection))
                ->table('users')
                ->select('reputation')
                ->where('id', $userId)
                ->first();
            if (!is_array($row) || !array_key_exists('reputation', $row)) {
                return true;
            }
            $currentRep = (int)$row['reputation'];
            if ($currentRep === 0) {
                return true;
            }
            if ($currentRep < $points) {
                return false;
            }

            $affected = (new QueryBuilder($this->connection))
                ->table('users')
                ->where('id', $userId)
                ->where('reputation', '>=', $points)
                ->decrement('reputation', $points);
            return $affected === 1;
        } catch (\Throwable) {
            return true;
        }
    }

    public function creditUserPointsIfPresent(int $userId, int $points): void
    {
        if ($userId <= 0 || $points <= 0) {
            return;
        }

        try {
            (new QueryBuilder($this->connection))
                ->table('users')
                ->where('id', $userId)
                ->increment('reputation', $points);
        } catch (\Throwable $e) {
            unset($e);
        }
    }

    public function insertPrediction(string $tenantId, int $pollId, int $userId, int $optionId, int $wagerPoints, string $createdAt): int
    {
        $id = (new QueryBuilder($this->connection))
            ->table('poll_predictions')
            ->insertGetId([
                'tenant_id' => $tenantId,
                'poll_id' => $pollId,
                'user_id' => $userId,
                'option_id' => $optionId,
                'wager_points' => $wagerPoints,
                'status' => 'placed',
                'created_at' => $createdAt,
            ]);

        return (int)$id;
    }

    public function getPredictionSummary(int $pollId, string $tenantId): array
    {
        return (new QueryBuilder($this->connection))
            ->table('poll_predictions')
            ->select(
                'option_id',
                new Expression('SUM(wager_points) as total_wager'),
                new Expression('COUNT(user_id) as predictor_count')
            )
            ->where('poll_id', $pollId)
            ->where('tenant_id', $tenantId)
            ->groupBy('option_id')
            ->get();
    }

    public function getPredictionsForPoll(int $pollId, string $tenantId): array
    {
        return (new QueryBuilder($this->connection))
            ->table('poll_predictions')
            ->select('id', 'user_id', 'option_id', 'wager_points', 'status')
            ->where('poll_id', $pollId)
            ->where('tenant_id', $tenantId)
            ->get();
    }

    public function updatePredictionResult(int $id, string $status, int $payoutPoints): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('poll_predictions')
            ->where('id', $id)
            ->update([
                'status' => $status,
                'payout_points' => $payoutPoints,
            ]);

        return $affected >= 0;
    }

    public function insertBracketMatch(string $tenantId, int $pollId, int $roundNumber, int $matchNumber, int $optionAId, int $optionBId, string $createdAt): int
    {
        $id = (new QueryBuilder($this->connection))
            ->table('poll_bracket_matches')
            ->insertGetId([
                'tenant_id' => $tenantId,
                'poll_id' => $pollId,
                'round_number' => $roundNumber,
                'match_number' => $matchNumber,
                'option_a_id' => $optionAId,
                'option_b_id' => $optionBId,
                'is_completed' => 0,
                'created_at' => $createdAt,
            ]);

        return (int)$id;
    }

    public function getBracketMatches(int $pollId, string $tenantId): array
    {
        return (new QueryBuilder($this->connection))
            ->table('poll_bracket_matches')
            ->where('poll_id', $pollId)
            ->where('tenant_id', $tenantId)
            ->orderBy('round_number', 'ASC')
            ->orderBy('match_number', 'ASC')
            ->get();
    }

    public function findBracketMatch(int $id, string $tenantId): ?array
    {
        return (new QueryBuilder($this->connection))
            ->table('poll_bracket_matches')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();
    }

    public function incrementVoteA(int $matchId): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('poll_bracket_matches')
            ->where('id', $matchId)
            ->increment('votes_a', 1);

        return $affected >= 0;
    }

    public function incrementVoteB(int $matchId): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('poll_bracket_matches')
            ->where('id', $matchId)
            ->increment('votes_b', 1);

        return $affected >= 0;
    }

    public function getMatchVotes(int $matchId): ?array
    {
        return (new QueryBuilder($this->connection))
            ->table('poll_bracket_matches')
            ->select('votes_a', 'votes_b')
            ->where('id', $matchId)
            ->first();
    }

    public function setBracketWinner(int $matchId, int $winnerId, string $tenantId): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('poll_bracket_matches')
            ->where('id', $matchId)
            ->where('tenant_id', $tenantId)
            ->update([
                'winner_id' => $winnerId,
                'is_completed' => 1,
            ]);

        return $affected > 0;
    }
}
