<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\FileLoader;
use App\Core\Path;
use App\Database\Connection;
use App\Infrastructure\Persistence\DatabaseLoreRepository;
use App\Services\LoreGraphService;
use PHPUnit\Framework\TestCase;

final class LoreGraphServiceIntegrationTest extends TestCase
{
    private Connection $connection;
    private LoreGraphService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = FileLoader::load(Path::base('database/migrations/140_create_collaborative_lore_tables.php'));
        $migration->up($pdo);

        $pdo->exec("DELETE FROM lore_node_revisions WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM lore_relations WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM lore_nodes WHERE tenant_id = 'default'");

        $repo = new DatabaseLoreRepository($this->connection);
        $this->service = new LoreGraphService($repo);
    }

    public function testCreateAndEditNodeWithRevisions(): void
    {
        $node = $this->service->createNode(1, [
            'slug' => 'gear-5',
            'title' => 'Gear 5: Sun God Nika',
            'node_type' => 'concept',
            'summary' => 'Luffy awakened devil fruit form',
            'content_body' => 'The peak of Luffy abilities.',
            'anime_id' => 10,
        ], 'default');

        self::assertGreaterThan(0, $node['id']);
        self::assertSame('gear-5', $node['slug']);
        self::assertSame(1, $node['version']);

        $updated = $this->service->updateNode((int)$node['id'], 2, [
            'summary' => 'Updated Sun God Nika summary',
            'content_body' => 'Expanded details on mythical zoan transformation.',
            'change_summary' => 'Added lore origins',
        ], 'default');

        self::assertSame(2, $updated['version']);

        $revisions = $this->service->getNodeRevisions((int)$node['id'], 'default');
        self::assertCount(2, $revisions);
        self::assertSame(2, (int)$revisions[0]['version']);
        self::assertSame(1, (int)$revisions[1]['version']);
    }

    public function testLinkNodesAndGetGraph(): void
    {
        $luffy = $this->service->createNode(1, ['slug' => 'monkey-d-luffy', 'title' => 'Monkey D. Luffy', 'node_type' => 'character'], 'default');
        $zoro = $this->service->createNode(1, ['slug' => 'roronoa-zoro', 'title' => 'Roronoa Zoro', 'node_type' => 'character'], 'default');

        $linked = $this->service->linkNodes((int)$luffy['id'], (int)$zoro['id'], 'allied_with', ['first_mate' => true], 'default');
        self::assertTrue($linked);

        $graph = $this->service->getNodeWithGraph((int)$luffy['id'], 'default');
        self::assertNotNull($graph);
        self::assertCount(1, $graph['outgoing_relations']);
        self::assertSame('Roronoa Zoro', $graph['outgoing_relations'][0]['target_title']);
        self::assertSame('allied_with', $graph['outgoing_relations'][0]['relation_type']);
    }

    public function testSearchNodes(): void
    {
        $this->service->createNode(1, ['slug' => 'rasengan', 'title' => 'Rasengan Technique', 'node_type' => 'concept', 'summary' => 'Spinning ball of chakra'], 'default');
        $this->service->createNode(1, ['slug' => 'chidori', 'title' => 'Chidori Lightning Blade', 'node_type' => 'concept', 'summary' => 'Concentrated lightning chakra'], 'default');

        $results = $this->service->searchNodes('chakra', null, 'default', 10);
        self::assertCount(2, $results);

        $specific = $this->service->searchNodes('Lightning', 'concept', 'default', 10);
        self::assertCount(1, $specific);
        self::assertSame('Chidori Lightning Blade', $specific[0]['title']);
    }
}
