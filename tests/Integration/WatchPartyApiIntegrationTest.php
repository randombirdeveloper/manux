<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Http\Controllers\Api\V1\WatchPartyApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\DatabaseWatchPartyRepository;
use App\Services\WatchPartyService;
use PHPUnit\Framework\TestCase;

final class WatchPartyApiIntegrationTest extends TestCase
{
    private Connection $connection;
    private WatchPartyApiController $controller;
    private WatchPartyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = \App\Core\FileLoader::load('database/migrations/139_create_watch_parties_tables.php');
        $migration->up($pdo);

        $pdo->exec("DELETE FROM watch_party_chat WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM watch_party_participants WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM watch_parties WHERE tenant_id = 'default'");

        $repo = new DatabaseWatchPartyRepository($this->connection);
        $this->service = new WatchPartyService($repo);
        $this->controller = new WatchPartyApiController($this->service);
    }

    public function testCreateShowAndIndexParties(): void
    {
        $createReq = (new Psr7Request('POST', '/api/v1/watch-parties'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody([
                'title' => 'Chainsaw Man Movie Premier Party',
                'anime_id' => 1234,
                'episode_number' => 1,
            ]);

        $createRes = $this->controller->create($createReq);
        self::assertSame(200, $createRes->getStatusCode());
        $createBody = json_decode((string)$createRes->getBody(), true);
        self::assertTrue($createBody['success']);
        $partyId = (int)$createBody['data']['watch_party']['id'];

        $showReq = (new Psr7Request('GET', '/api/v1/watch-parties/' . $partyId))
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $partyId);

        $showRes = $this->controller->show($showReq);
        self::assertSame(200, $showRes->getStatusCode());
        $showBody = json_decode((string)$showRes->getBody(), true);
        self::assertSame('Chainsaw Man Movie Premier Party', $showBody['data']['watch_party']['title']);

        $indexReq = (new Psr7Request('GET', '/api/v1/watch-parties'))
            ->withAttribute('tenant_id', 'default');

        $indexRes = $this->controller->index($indexReq);
        self::assertSame(200, $indexRes->getStatusCode());
    }

    public function testJoinSyncAndChatFlow(): void
    {
        $party = $this->service->createParty(1, [
            'title' => 'Evangelion 3.0+1.0 Stream',
        ], 'default');
        $partyId = (int)$party['id'];

        $joinReq = (new Psr7Request('POST', '/api/v1/watch-parties/' . $partyId . '/join'))
            ->withAttribute('auth_user_id', 5)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $partyId);

        $joinRes = $this->controller->join($joinReq);
        self::assertSame(200, $joinRes->getStatusCode());

        $syncReq = (new Psr7Request('POST', '/api/v1/watch-parties/' . $partyId . '/sync'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $partyId)
            ->withParsedBody([
                'state' => 'playing',
                'timestamp_sec' => 45.2,
            ]);

        $syncRes = $this->controller->syncState($syncReq);
        self::assertSame(200, $syncRes->getStatusCode());

        $chatReq = (new Psr7Request('POST', '/api/v1/watch-parties/' . $partyId . '/chat'))
            ->withAttribute('auth_user_id', 5)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $partyId)
            ->withParsedBody([
                'message' => 'Soundtrack just kicked in!',
                'timestamp_sec' => 45.2,
            ]);

        $chatRes = $this->controller->chat($chatReq);
        self::assertSame(200, $chatRes->getStatusCode());

        $getChatReq = (new Psr7Request('GET', '/api/v1/watch-parties/' . $partyId . '/chat'))
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $partyId);

        $getChatRes = $this->controller->getChat($getChatReq);
        self::assertSame(200, $getChatRes->getStatusCode());
        $chatBody = json_decode((string)$getChatRes->getBody(), true);
        self::assertCount(1, $chatBody['data']['messages']);
    }
}
