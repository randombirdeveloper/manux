<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Http\Psr7Request;
use App\Plugins\Contracts\ExternalListProviderInterface;
use App\Plugins\MediaLibraryPlugin\Controllers\MediaSyncApiController;
use App\Plugins\MediaLibraryPlugin\Services\MediaSyncHubService;
use App\Plugins\Ports\UserProgressPort;
use PHPUnit\Framework\TestCase;

final class MediaSyncApiIntegrationTest extends TestCase
{
    private Connection $connection;
    private MediaSyncApiController $controller;
    private MediaSyncHubService $syncHub;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = \App\Core\FileLoader::load('database/migrations/134_create_media_sync_logs_table.php');
        $migration->up($pdo);

        $pdo->exec("DELETE FROM media_sync_logs WHERE tenant_id = 'default'");

        $progressPortMock = $this->createMock(UserProgressPort::class);
        $progressPortMock->method('updateUserProgress')->willReturn(true);

        $repo = new \App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\MediaSyncRepository($this->connection);
        $this->syncHub = new MediaSyncHubService($repo, $progressPortMock);

        $dummyProvider = new class () implements ExternalListProviderInterface {
            public function getProviderKey(): string
            {
                return 'anilist';
            }

            public function getProviderName(): string
            {
                return 'AniList';
            }

            public function search(string $query, string $type = 'anime', int $limit = 10): array
            {
                return [];
            }

            public function importUserList(string $remoteUsernameOrToken, array $options = []): array
            {
                return [
                    'items' => [
                        ['media_id' => 201, 'progress' => 8, 'score' => 8.5, 'status' => 'watching'],
                    ],
                ];
            }

            public function getRateLimitStatus(): array
            {
                return ['remaining' => 90, 'reset_at' => time() + 60];
            }
        };

        $this->syncHub->registerProvider($dummyProvider);
        $this->controller = new MediaSyncApiController($this->syncHub);
    }

    public function testMediaSyncEndpointSuccess(): void
    {
        $request = (new Psr7Request('POST', '/api/v1/media/sync'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody([
                'provider' => 'anilist',
                'token' => 'mock_token_123',
                'strategy' => 'latest_timestamp',
            ]);

        $response = $this->controller->sync($request);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertSame('anilist', $body['data']['provider']);
        self::assertSame(1, $body['data']['items_synced']);
    }

    public function testMediaSyncStatusEndpoint(): void
    {
        $request = (new Psr7Request('GET', '/api/v1/media/sync/status'))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default');

        $response = $this->controller->status($request);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        self::assertContains('anilist', $body['data']['providers']);
    }
}
