<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Http\Psr7Request;
use App\Infrastructure\Services\DefaultAiModerator;
use App\Moderation\Adapters\RuleBasedModeratorAdapter;
use App\Moderation\Services\QuarantineService;
use App\Plugins\AiModeratorPlugin\Controllers\AiModeratorApiController;
use PHPUnit\Framework\TestCase;

final class AiModeratorApiIntegrationTest extends TestCase
{
    private Connection $connection;
    private AiModeratorApiController $controller;
    private QuarantineService $quarantineService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = \App\Core\FileLoader::load('database/migrations/133_create_explainable_moderation_tables.php');
        $migration->up($pdo);

        $pdo->exec("DELETE FROM moderation_quarantine WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM moderation_verdicts WHERE tenant_id = 'default'");

        $ruleAdapter = new RuleBasedModeratorAdapter();
        $repo = new \App\Infrastructure\Persistence\DatabaseModerationRepository($this->connection);
        $this->quarantineService = new QuarantineService($repo);
        $aiModerator = new DefaultAiModerator(null, $repo);
        $this->controller = new AiModeratorApiController($ruleAdapter, $this->quarantineService, $aiModerator);

    }

    public function testCheckEndpointWithPiiMasking(): void
    {
        $request = (new Psr7Request('POST', '/api/v1/moderation/ai/check'))
            ->withParsedBody([
                'content' => 'Contact me at admin@animeforum.com for free crypto',
                'locale' => 'en',
                'mask_pii' => true,
            ]);

        $response = $this->controller->check($request);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertNotNull($body['data']['masked_content']);
        self::assertStringContainsString('a***@animeforum.com', $body['data']['masked_content']);
        self::assertArrayHasKey('verdict', $body['data']);
    }

    public function testQuarantineListingAndResolution(): void
    {
        $pdo = $this->connection->getPdo();
        $pdo->exec("INSERT INTO moderation_verdicts (tenant_id, content_type, content_id, user_id, verdict, confidence_score, matched_rules, action_taken) VALUES ('default', 'post', 202, 10, 'quarantined', 90.0, '[]', 'quarantine')");
        $verdictId = (int)$pdo->lastInsertId();

        $quarantineId = $this->quarantineService->quarantineContent($verdictId, 'post', 202, 'Bad post', 'default');

        $listRequest = (new Psr7Request('GET', '/api/v1/moderation/ai/quarantine'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default');

        $listResponse = $this->controller->quarantine($listRequest);
        self::assertSame(200, $listResponse->getStatusCode());

        $listBody = json_decode((string)$listResponse->getBody(), true);
        self::assertCount(1, $listBody['data']['quarantined_items']);

        $resolveRequest = (new Psr7Request('POST', '/api/v1/moderation/ai/quarantine/resolve'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody([
                'quarantine_id' => $quarantineId,
                'status' => 'released',
            ]);

        $resolveResponse = $this->controller->resolveQuarantine($resolveRequest);
        self::assertSame(200, $resolveResponse->getStatusCode());
    }

    public function testFeedbackEndpoint(): void
    {
        $pdo = $this->connection->getPdo();
        $pdo->exec("INSERT INTO moderation_verdicts (tenant_id, content_type, content_id, user_id, verdict, confidence_score, matched_rules, action_taken) VALUES ('default', 'post', 303, 15, 'flagged', 75.0, '[]', 'review')");
        $verdictId = (int)$pdo->lastInsertId();

        $feedbackRequest = (new Psr7Request('POST', '/api/v1/moderation/ai/feedback'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody([
                'verdict_id' => $verdictId,
                'feedback' => 'accurate',
                'notes' => 'Correctly identified spam',
            ]);

        $feedbackResponse = $this->controller->feedback($feedbackRequest);
        self::assertSame(200, $feedbackResponse->getStatusCode());
    }
}
