<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Http\Psr7Request;
use App\Modules\Discovery\Application\Service\UnifiedSearchService;
use App\Modules\Discovery\Http\Controller\Api\UnifiedSearchApiController;
use PHPUnit\Framework\TestCase;

final class UnifiedSearchApiIntegrationTest extends TestCase
{
    private Connection $connection;
    private UnifiedSearchApiController $controller;

    private \Tests\Support\TestDatabaseLifecycle $lifecycle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lifecycle = new \Tests\Support\TestDatabaseLifecycle();
        $this->lifecycle->reset();

        $container = \App\Core\Container::getInstance() ?? new \App\Core\Container();
        \App\Core\Container::setInstance($container);

        $this->connection = $container->has(Connection::class) ? $container->get(Connection::class) : new Connection();
        $searchService = new UnifiedSearchService($this->connection);
        $this->controller = new UnifiedSearchApiController($searchService);
    }

    public function testSearchOmniEndpointWithResults(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');
        $pdo->exec("INSERT INTO threads (category_id, user_id, title, slug, content, created_at, updated_at) VALUES (1, 1, 'One Piece Egghead Arc Discussion Test', 'one-piece-egghead-test', 'Luffy enters Egghead Island.', '$now', '$now')");

        $request = (new Psr7Request('GET', '/api/v1/search/omni'))
            ->withQueryParams(['q' => 'Egghead', 'limit' => '10']);

        $response = $this->controller->search($request);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertGreaterThanOrEqual(1, $body['data']['total']);
    }

    public function testSearchOmniEndpointEmptyQuery(): void
    {
        $request = (new Psr7Request('GET', '/api/v1/search/omni'))
            ->withQueryParams(['q' => '']);

        $response = $this->controller->search($request);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertSame(0, $body['data']['total']);
        self::assertEmpty($body['data']['items']);
    }
}
