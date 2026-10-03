<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Http\Controllers\Api\V1\LoreApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\DatabaseLoreRepository;
use App\Services\LoreGraphService;
use PHPUnit\Framework\TestCase;

final class LoreApiIntegrationTest extends TestCase
{
    private Connection $connection;
    private LoreApiController $controller;
    private LoreGraphService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = \App\Core\FileLoader::load('database/migrations/140_create_collaborative_lore_tables.php');
        $migration->up($pdo);

        $pdo->exec("DELETE FROM lore_node_revisions WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM lore_relations WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM lore_nodes WHERE tenant_id = 'default'");

        $repo = new DatabaseLoreRepository($this->connection);
        $this->service = new LoreGraphService($repo);
        $this->controller = new LoreApiController($this->service);
    }

    public function testCreateShowAndUpdateLoreNode(): void
    {
        $createReq = (new Psr7Request('POST', '/api/v1/lore/nodes'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody([
                'slug' => 'bankai',
                'title' => 'Bankai Final Release',
                'node_type' => 'concept',
                'summary' => 'Second and final upgrade of a Zanpakuto',
            ]);

        $createRes = $this->controller->createNode($createReq);
        self::assertSame(200, $createRes->getStatusCode());
        $createBody = json_decode((string)$createRes->getBody(), true);
        self::assertTrue($createBody['success']);
        $nodeId = (int)$createBody['data']['node']['id'];

        $showReq = (new Psr7Request('GET', '/api/v1/lore/nodes/' . $nodeId))
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $nodeId);

        $showRes = $this->controller->showNode($showReq);
        self::assertSame(200, $showRes->getStatusCode());
        $showBody = json_decode((string)$showRes->getBody(), true);
        self::assertSame('Bankai Final Release', $showBody['data']['node']['title']);

        $updateReq = (new Psr7Request('PUT', '/api/v1/lore/nodes/' . $nodeId))
            ->withAttribute('auth_user_id', 2)
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('id', $nodeId)
            ->withParsedBody([
                'title' => 'Bankai Ultimate Form',
                'summary' => 'Updated Bankai summary',
            ]);

        $updateRes = $this->controller->updateNode($updateReq);
        self::assertSame(200, $updateRes->getStatusCode());
        $updateBody = json_decode((string)$updateRes->getBody(), true);
        self::assertSame(2, $updateBody['data']['node']['version']);
    }

    public function testCreateRelationAndSearchLore(): void
    {
        $nodeA = $this->service->createNode(1, ['slug' => 'itachi', 'title' => 'Itachi Uchiha', 'node_type' => 'character'], 'default');
        $nodeB = $this->service->createNode(1, ['slug' => 'sasuke', 'title' => 'Sasuke Uchiha', 'node_type' => 'character'], 'default');

        $relReq = (new Psr7Request('POST', '/api/v1/lore/relations'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody([
                'source_node_id' => (int)$nodeA['id'],
                'target_node_id' => (int)$nodeB['id'],
                'relation_type' => 'brother_of',
            ]);

        $relRes = $this->controller->createRelation($relReq);
        self::assertSame(200, $relRes->getStatusCode());

        $searchReq = (new Psr7Request('GET', '/api/v1/lore/search'))
            ->withAttribute('tenant_id', 'default')
            ->withQueryParams([
                'q' => 'Uchiha',
            ]);

        $searchRes = $this->controller->search($searchReq);
        self::assertSame(200, $searchRes->getStatusCode());
        $searchBody = json_decode((string)$searchRes->getBody(), true);
        self::assertCount(2, $searchBody['data']['results']);
    }
}
