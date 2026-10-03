<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Http\Psr7Request;
use App\Plugins\PwaPlugin\Controllers\PwaApiController;
use App\Plugins\PwaPlugin\Services\CacheVersionManager;
use App\Plugins\PwaPlugin\Services\OfflineSyncService;
use PHPUnit\Framework\TestCase;

final class PwaApiIntegrationTest extends TestCase
{
    private Connection $connection;
    private PwaApiController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = \App\Core\FileLoader::load('database/migrations/131_create_pwa_offline_sync_tables.php');
        $migration->up($pdo);

        $pdo->exec("DELETE FROM pwa_offline_actions WHERE tenant_id = 'default'");

        $repo = new \App\Plugins\PwaPlugin\Infrastructure\Persistence\PwaOfflineSyncRepository($this->connection);
        $syncService = new OfflineSyncService($repo);
        $cacheManager = new CacheVersionManager($repo, 'v2.1.0');
        $this->controller = new PwaApiController($syncService, $cacheManager);

    }

    public function testCacheManifestEndpoint(): void
    {
        $request = new Psr7Request('GET', '/api/v1/pwa/cache-manifest');
        $response = $this->controller->cacheManifest($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertSame('v2.1.0', $body['data']['version']);
        self::assertNotEmpty($body['data']['strategies']);
    }

    public function testSyncEndpointValidationFailure(): void
    {
        $request = (new Psr7Request('POST', '/api/v1/pwa/sync'))
            ->withAttribute('auth_user_id', 1)
            ->withParsedBody([]);

        $response = $this->controller->sync($request);
        self::assertSame(422, $response->getStatusCode());
    }

    public function testSyncEndpointSuccess(): void
    {
        $request = (new Psr7Request('POST', '/api/v1/pwa/sync'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody([
                'mutations' => [
                    [
                        'client_mutation_id' => 'api_mut_1',
                        'action_type' => 'bookmark_toggle',
                        'payload' => ['thread_id' => 99],
                    ],
                ],
            ]);

        $response = $this->controller->sync($request);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertSame(1, $body['data']['synced_count']);
        self::assertContains('api_mut_1', $body['data']['synced_ids']);
    }

    public function testStorageStatsEndpoint(): void
    {
        $request = (new Psr7Request('GET', '/api/v1/pwa/storage-stats'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default');

        $response = $this->controller->storageStats($request);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertSame(1, $body['data']['user_id']);
        self::assertArrayHasKey('status', $body['data']);
    }
}
