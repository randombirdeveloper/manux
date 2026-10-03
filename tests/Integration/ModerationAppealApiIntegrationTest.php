<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Http\Controllers\Api\V1\ModerationAppealApiController;
use App\Http\Psr7Request;
use App\Moderation\Services\AppealService;
use PHPUnit\Framework\TestCase;

final class ModerationAppealApiIntegrationTest extends TestCase
{
    private Connection $connection;
    private ModerationAppealApiController $controller;
    private AppealService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = \App\Core\FileLoader::load('database/migrations/136_create_moderation_appeals_table.php');
        $migration->up($pdo);

        $pdo->exec("DELETE FROM moderation_appeals WHERE tenant_id = 'default'");

        $repo = new \App\Infrastructure\Persistence\DatabaseModerationRepository($this->connection);
        $this->service = new AppealService($repo);
        $this->controller = new ModerationAppealApiController($this->service);

    }

    public function testSubmitAppealEndpoint(): void
    {
        $request = (new Psr7Request('POST', '/api/v1/moderation/appeals'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody([
                'target_type' => 'post',
                'target_id' => 505,
                'reason' => 'This was a misunderstanding of anime quote.',
            ]);

        $response = $this->controller->submit($request);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertSame('pending', $body['data']['status']);
    }

    public function testMyAppealsAndQueueEndpoints(): void
    {
        $this->service->createAppeal(5, 'post', 606, 'Misflagged comment', null, 'default');

        $myRequest = (new Psr7Request('GET', '/api/v1/moderation/appeals/my'))
            ->withAttribute('auth_user_id', 5)
            ->withAttribute('tenant_id', 'default');

        $myResponse = $this->controller->myAppeals($myRequest);
        self::assertSame(200, $myResponse->getStatusCode());
        $myBody = json_decode((string)$myResponse->getBody(), true);
        self::assertCount(1, $myBody['data']['appeals']);

        $queueRequest = (new Psr7Request('GET', '/api/v1/moderation/appeals/queue'))
            ->withAttribute('auth_user_id', 99)
            ->withAttribute('tenant_id', 'default');

        $queueResponse = $this->controller->queue($queueRequest);
        self::assertSame(200, $queueResponse->getStatusCode());
        $queueBody = json_decode((string)$queueResponse->getBody(), true);
        self::assertCount(1, $queueBody['data']['pending_appeals']);
    }

    public function testReviewAppealEndpoint(): void
    {
        $appeal = $this->service->createAppeal(5, 'post', 707, 'Appealing auto-quarantine', null, 'default');
        $appealId = (int)$appeal['id'];

        $reviewRequest = (new Psr7Request('POST', '/api/v1/moderation/appeals/' . $appealId . '/review'))
            ->withAttribute('auth_user_id', 99)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $appealId)
            ->withParsedBody([
                'decision' => 'approved',
                'notes' => 'Content restored after review',
            ]);

        $reviewResponse = $this->controller->review($reviewRequest);
        self::assertSame(200, $reviewResponse->getStatusCode());
    }
}
