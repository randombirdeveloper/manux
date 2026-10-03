<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Services\BracketTournamentService;
use App\Services\InstantRunoffTallyService;
use App\Services\PredictionMarketService;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class AdvancedPollApiController extends ApiController
{
    private InstantRunoffTallyService $irvService;
    private PredictionMarketService $predictionService;
    private BracketTournamentService $bracketService;

    public function __construct(
        ?InstantRunoffTallyService $irvService = null,
        ?PredictionMarketService $predictionService = null,
        ?BracketTournamentService $bracketService = null
    ) {
        parent::__construct();
        $this->irvService = $irvService ?? app(InstantRunoffTallyService::class);
        $this->predictionService = $predictionService ?? app(PredictionMarketService::class);
        $this->bracketService = $bracketService ?? app(BracketTournamentService::class);
    }

    public function rankedVote(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $pollId = (int)($request->getAttribute('id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($pollId <= 0) {
            $pollId = (int)($body['poll_id'] ?? 0);
        }

        $rankedOptions = (array)($body['ranked_option_ids'] ?? []);

        if ($pollId <= 0 || empty($rankedOptions)) {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $this->irvService->castRankedVote($userId, $pollId, $rankedOptions, $tenantId);
            return $this->jsonResponse([
                'message' => 'advanced_polls.ranked_vote_success',
                'poll_id' => $pollId,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function rankedResults(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $pollId = (int)($request->getAttribute('id') ?? 0);
        $params = $request->getQueryParams();

        if ($pollId <= 0) {
            $pollId = (int)($params['poll_id'] ?? 0);
        }

        if ($pollId <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $options = [];
        if (isset($params['options'])) {
            $options = is_array($params['options'])
                ? array_map('intval', $params['options'])
                : array_map('intval', explode(',', (string)$params['options']));
        }

        $results = $this->irvService->tallyPoll($pollId, $options, $tenantId);
        return $this->jsonResponse([
            'poll_id' => $pollId,
            'results' => $results,
        ]);
    }

    public function predict(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $pollId = (int)($request->getAttribute('id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($pollId <= 0) {
            $pollId = (int)($body['poll_id'] ?? 0);
        }

        $optionId = (int)($body['option_id'] ?? 0);
        $wagerPoints = (int)($body['wager_points'] ?? 0);

        if ($pollId <= 0 || $optionId <= 0 || $wagerPoints <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $prediction = $this->predictionService->placePrediction($userId, $pollId, $optionId, $wagerPoints, $tenantId);
            return $this->jsonResponse([
                'message' => 'advanced_polls.prediction_placed',
                'prediction' => $prediction,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function predictionPool(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $pollId = (int)($request->getAttribute('id') ?? 0);
        $params = $request->getQueryParams();

        if ($pollId <= 0) {
            $pollId = (int)($params['poll_id'] ?? 0);
        }

        if ($pollId <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $pool = $this->predictionService->getPredictionPool($pollId, $tenantId);
        return $this->jsonResponse($pool);
    }

    public function resolvePrediction(ServerRequestInterface $request): Psr7Response
    {
        $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $pollId = (int)($request->getAttribute('id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($pollId <= 0) {
            $pollId = (int)($body['poll_id'] ?? 0);
        }

        $winningOptionId = (int)($body['winning_option_id'] ?? 0);

        if ($pollId <= 0 || $winningOptionId <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $result = $this->predictionService->resolvePrediction($pollId, $winningOptionId, $tenantId);
        return $this->jsonResponse([
            'message' => 'advanced_polls.prediction_resolved',
            'result' => $result,
        ]);
    }

    public function createBracket(ServerRequestInterface $request): Psr7Response
    {
        $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $pollId = (int)($request->getAttribute('id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($pollId <= 0) {
            $pollId = (int)($body['poll_id'] ?? 0);
        }

        $options = (array)($body['participant_option_ids'] ?? []);

        if ($pollId <= 0 || count($options) < 2) {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $bracket = $this->bracketService->createBracket($pollId, $options, $tenantId);
            return $this->jsonResponse([
                'message' => 'advanced_polls.bracket_created',
                'bracket' => $bracket,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function getBracket(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $pollId = (int)($request->getAttribute('id') ?? 0);
        $params = $request->getQueryParams();

        if ($pollId <= 0) {
            $pollId = (int)($params['poll_id'] ?? 0);
        }

        if ($pollId <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $matches = $this->bracketService->getBracketMatches($pollId, $tenantId);
        return $this->jsonResponse([
            'poll_id' => $pollId,
            'matches' => $matches,
        ]);
    }

    public function voteBracket(ServerRequestInterface $request): Psr7Response
    {
        $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $matchId = (int)($request->getAttribute('match_id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($matchId <= 0) {
            $matchId = (int)($body['match_id'] ?? 0);
        }

        $optionId = (int)($body['option_id'] ?? 0);

        if ($matchId <= 0 || $optionId <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $res = $this->bracketService->voteMatch($matchId, $optionId, $tenantId);
            return $this->jsonResponse([
                'message' => 'advanced_polls.bracket_voted',
                'match' => $res,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }
}
