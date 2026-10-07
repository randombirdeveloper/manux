<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\FileLoader;
use App\Core\Path;
use App\Database\Connection;
use App\Plugins\Contracts\ExternalListProviderInterface;
use App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence\MediaSyncRepository;
use App\Plugins\MediaLibraryPlugin\Services\MediaSyncHubService;
use PHPUnit\Framework\TestCase;

final class MediaSyncHubIntegrationTest extends TestCase
{
    private Connection $connection;
    private MediaSyncHubService $hubService;
    private MediaSyncRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = FileLoader::load(Path::base('database/migrations/134_create_media_sync_logs_table.php'));
        $migration->up($pdo);

        $pdo->exec("DELETE FROM media_sync_logs WHERE tenant_id = 'default'");

        $this->repository = new MediaSyncRepository($this->connection);
        $this->hubService = new MediaSyncHubService($this->repository);
    }

    public function testRegisterAndRetrieveProviders(): void
    {
        $mockProvider = new class () implements ExternalListProviderInterface {
            public function getProviderKey(): string
            {
                return 'mock_mal';
            }
            public function getProviderName(): string
            {
                return 'Mock MAL';
            }
            public function search(string $query, string $type = 'anime', int $limit = 10): array
            {
                return [];
            }
            public function importUserList(string $remoteUsernameOrToken, array $options = []): array
            {
                return [
                    'items' => [
                        ['media_id' => 101, 'progress' => 12, 'score' => 9.0, 'status' => 'completed'],
                    ],
                ];
            }
            public function getRateLimitStatus(): array
            {
                return ['remaining' => 100];
            }
        };

        $this->hubService->registerProvider($mockProvider);

        self::assertContains('mock_mal', $this->hubService->getRegisteredProviders());
        self::assertNotNull($this->hubService->getProvider('mock_mal'));
    }

    public function testSyncUserMediaAndLogging(): void
    {
        $mockProvider = new class () implements ExternalListProviderInterface {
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
                        ['media_id' => 201, 'progress' => 5, 'score' => 8.5, 'status' => 'watching'],
                        ['media_id' => 202, 'progress' => 24, 'score' => 10.0, 'status' => 'completed'],
                    ],
                ];
            }
            public function getRateLimitStatus(): array
            {
                return ['remaining' => 100];
            }
        };

        $this->hubService->registerProvider($mockProvider);

        $syncResult = $this->hubService->syncUserMedia(1, 'anilist', 'otaku_user', 'latest_timestamp', 'default');
        self::assertSame('anilist', $syncResult['provider']);
        self::assertSame(2, $syncResult['items_synced']);
        self::assertSame('completed', $syncResult['status']);

        $logs = $this->hubService->getSyncLogs(1, 'default');
        self::assertCount(1, $logs);
        self::assertSame('anilist', $logs[0]['provider']);
        self::assertSame(2, (int)$logs[0]['items_synced']);
    }
}
