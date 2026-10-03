<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Http\Controllers\Api\V1\AdvancedPollApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\DatabaseAdvancedPollRepository;
use App\Services\BracketTournamentService;
use App\Services\InstantRunoffTallyService;
use App\Services\PredictionMarketService;
use PHPUnit\Framework\TestCase;

final class AdvancedPollApiIntegrationTest extends TestCase
{
    private Connection $connection;
    private AdvancedPollApiController $controller;
    private InstantRunoffTallyService $irvService;
    private PredictionMarketService $predictionService;
    private BracketTournamentService $bracketService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = \App\Core\FileLoader::load('database/migrations/137_create_advanced_polls_tables.php');
        $migration->up($pdo);

        $pdo->exec("DELETE FROM poll_ranked_votes WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM poll_predictions WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM poll_bracket_matches WHERE tenant_id = 'default'");

        $repo = new DatabaseAdvancedPollRepository($this->connection);
        $this->irvService = new InstantRunoffTallyService($repo);
        $this->predictionService = new PredictionMarketService($repo);
        $this->bracketService = new BracketTournamentService($repo);

        $this->controller = new AdvancedPollApiController(
            $this->irvService,
            $this->predictionService,
            $this->bracketService
        );
    }

    public function testRankedVoteAndResultsEndpoints(): void
    {
        $voteReq = (new Psr7Request('POST', '/api/v1/polls/1/ranked-vote'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', 1)
            ->withParsedBody([
                'ranked_option_ids' => [101, 102, 103],
            ]);

        $voteRes = $this->controller->rankedVote($voteReq);
        self::assertSame(200, $voteRes->getStatusCode());

        $resultsReq = (new Psr7Request('GET', '/api/v1/polls/1/ranked-results'))
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', 1)
            ->withQueryParams([
                'options' => '101,102,103',
            ]);

        $resultsRes = $this->controller->rankedResults($resultsReq);
        self::assertSame(200, $resultsRes->getStatusCode());
        $body = json_decode((string)$resultsRes->getBody(), true);
        self::assertTrue($body['success']);
        self::assertSame(101, $body['data']['results']['winner_id']);
    }

    public function testPredictionMarketEndpoints(): void
    {
        $predictReq = (new Psr7Request('POST', '/api/v1/polls/5/predict'))
            ->withAttribute('auth_user_id', 10)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', 5)
            ->withParsedBody([
                'option_id' => 50,
                'wager_points' => 150,
            ]);

        $predictRes = $this->controller->predict($predictReq);
        self::assertSame(200, $predictRes->getStatusCode());

        $poolReq = (new Psr7Request('GET', '/api/v1/polls/5/prediction-pool'))
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', 5);

        $poolRes = $this->controller->predictionPool($poolReq);
        self::assertSame(200, $poolRes->getStatusCode());
        $poolBody = json_decode((string)$poolRes->getBody(), true);
        self::assertSame(150, $poolBody['data']['total_pool']);

        $resolveReq = (new Psr7Request('POST', '/api/v1/polls/5/resolve-prediction'))
            ->withAttribute('auth_user_id', 99)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', 5)
            ->withParsedBody([
                'winning_option_id' => 50,
            ]);

        $resolveRes = $this->controller->resolvePrediction($resolveReq);
        self::assertSame(200, $resolveRes->getStatusCode());
        $resBody = json_decode((string)$resolveRes->getBody(), true);
        self::assertSame(1, $resBody['data']['result']['winners_count']);
    }

    public function testBracketTournamentEndpoints(): void
    {
        $createReq = (new Psr7Request('POST', '/api/v1/polls/12/bracket'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', 12)
            ->withParsedBody([
                'participant_option_ids' => [1, 2, 3, 4],
            ]);

        $createRes = $this->controller->createBracket($createReq);
        self::assertSame(200, $createRes->getStatusCode());
        $createBody = json_decode((string)$createRes->getBody(), true);
        $matches = $createBody['data']['bracket']['round_1_matches'];
        self::assertCount(2, $matches);
        $matchId = (int)$matches[0]['id'];

        $voteReq = (new Psr7Request('POST', '/api/v1/polls/bracket/' . $matchId . '/vote'))
            ->withAttribute('auth_user_id', 2)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('match_id', $matchId)
            ->withParsedBody([
                'option_id' => 1,
            ]);

        $voteRes = $this->controller->voteBracket($voteReq);
        self::assertSame(200, $voteRes->getStatusCode());
        $voteBody = json_decode((string)$voteRes->getBody(), true);
        self::assertSame(1, $voteBody['data']['match']['votes_a']);
    }
}
