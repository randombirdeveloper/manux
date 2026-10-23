<?php

declare(strict_types=1);

namespace App\Services;

use App\Infrastructure\Persistence\DatabaseAdvancedPollRepository;

final class PredictionMarketService
{
    private DatabaseAdvancedPollRepository $repository;

    public function __construct(?DatabaseAdvancedPollRepository $repository = null)
    {
        $this->repository = $repository ?? (function_exists('app') && app()->has(DatabaseAdvancedPollRepository::class) ? app(DatabaseAdvancedPollRepository::class) : new DatabaseAdvancedPollRepository());
    }

    public function placePrediction(
        int $userId,
        int $pollId,
        int $optionId,
        int $wagerPoints,
        string $tenantId = 'default'
    ): array {
        if ($wagerPoints <= 0) {
            throw new \InvalidArgumentException('validation.min');
        }
        if ($wagerPoints > 100000) {
            throw new \InvalidArgumentException('validation.max');
        }
        if ($this->repository->hasUserPrediction($tenantId, $pollId, $userId)) {
            throw new \InvalidArgumentException('advanced_polls.already_predicted');
        }

        $now = date('Y-m-d H:i:s');
        $id = $this->repository->insertPrediction($tenantId, $pollId, $userId, $optionId, $wagerPoints, $now);

        return [
            'id' => $id,
            'poll_id' => $pollId,
            'user_id' => $userId,
            'option_id' => $optionId,
            'wager_points' => $wagerPoints,
            'status' => 'placed',
        ];
    }

    public function getPredictionPool(int $pollId, string $tenantId = 'default'): array
    {
        $rows = $this->repository->getPredictionSummary($pollId, $tenantId);

        $totalPool = 0;
        $byOption = [];

        foreach ($rows as $row) {
            $optId = (int)$row['option_id'];
            $wager = (int)$row['total_wager'];
            $totalPool += $wager;
            $byOption[$optId] = [
                'option_id' => $optId,
                'total_wager' => $wager,
                'predictor_count' => (int)$row['predictor_count'],
            ];
        }

        foreach ($byOption as $optId => &$data) {
            $optionWager = $data['total_wager'];
            $data['percentage'] = $totalPool > 0 ? round(($optionWager / $totalPool) * 100.0, 1) : 0.0;
            $data['multiplier'] = $optionWager > 0 ? round($totalPool / (float)$optionWager, 2) : 1.0;
        }
        unset($data);

        return [
            'poll_id' => $pollId,
            'total_pool' => $totalPool,
            'options' => $byOption,
        ];
    }

    public function resolvePrediction(int $pollId, int $winningOptionId, string $tenantId = 'default'): array
    {
        $poolData = $this->getPredictionPool($pollId, $tenantId);
        $totalPool = $poolData['total_pool'];
        $winningWagerTotal = (int)($poolData['options'][$winningOptionId]['total_wager'] ?? 0);

        $predictions = $this->repository->getPredictionsForPoll($pollId, $tenantId);

        $winnersCount = 0;
        $payoutsDistributed = 0;

        foreach ($predictions as $p) {
            if (($p['status'] ?? 'placed') !== 'placed') {
                continue;
            }
            $predId = (int)$p['id'];
            $optId = (int)$p['option_id'];
            $wager = (int)$p['wager_points'];

            if ($optId === $winningOptionId) {
                $share = $winningWagerTotal > 0 ? ($wager / (float)$winningWagerTotal) : 0.0;
                $payout = (int)floor($share * $totalPool);

                $this->repository->updatePredictionResult($predId, 'won', $payout);

                $winnersCount++;
                $payoutsDistributed += $payout;
            } else {
                $this->repository->updatePredictionResult($predId, 'lost', 0);
            }
        }

        return [
            'poll_id' => $pollId,
            'winning_option_id' => $winningOptionId,
            'total_pool' => $totalPool,
            'winners_count' => $winnersCount,
            'payouts_distributed' => $payoutsDistributed,
        ];
    }
}
