<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\FileLoader;
use App\Core\Path;
use App\Database\Connection;
use App\Plugins\PwaPlugin\Infrastructure\Persistence\PwaOfflineSyncRepository;
use App\Plugins\PwaPlugin\Services\CacheVersionManager;
use App\Plugins\PwaPlugin\Services\OfflineSyncService;
use PHPUnit\Framework\TestCase;

final class PwaOfflineSyncIntegrationTest extends TestCase
{
    private Connection $connection;
    private OfflineSyncService $syncService;
    private CacheVersionManager $cacheManager;
    private PwaOfflineSyncRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = FileLoader::load(Path::base('database/migrations/131_create_pwa_offline_sync_tables.php'));
        $migration->up($pdo);

        $pdo->exec("DELETE FROM pwa_offline_actions WHERE tenant_id = 'default'");

        $this->repository = new PwaOfflineSyncRepository($this->connection);
        $this->syncService = new OfflineSyncService($this->repository);
        $this->cacheManager = new CacheVersionManager($this->repository, 'v2.1.0');
    }

    public function testBatchOfflineSyncProcessesActions(): void
    {
        $mutations = [
            [
                'client_mutation_id' => 'mut_test_001',
                'action_type' => 'bookmark_toggle',
                'payload' => ['thread_id' => 42],
            ],
            [
                'client_mutation_id' => 'mut_test_002',
                'action_type' => 'bookmark_toggle',
                'payload' => ['thread_id' => 99],
            ],
        ];

        $result = $this->syncService->syncBatch(1, $mutations, 'default');

        self::assertSame(2, $result['synced_count']);
        self::assertSame(0, $result['failed_count']);
        self::assertContains('mut_test_001', $result['synced_ids']);
        self::assertContains('mut_test_002', $result['synced_ids']);
    }

    public function testBatchOfflineSyncIdempotency(): void
    {
        $mutations = [
            [
                'client_mutation_id' => 'mut_idempotent_01',
                'action_type' => 'bookmark_toggle',
                'payload' => ['thread_id' => 10],
            ],
        ];

        $firstRun = $this->syncService->syncBatch(1, $mutations, 'default');
        self::assertSame(1, $firstRun['synced_count']);

        $secondRun = $this->syncService->syncBatch(1, $mutations, 'default');
        self::assertSame(1, $secondRun['synced_count']);
        self::assertSame(0, $secondRun['failed_count']);
    }

    public function testStorageStatsCalculation(): void
    {
        $stats = $this->cacheManager->getStorageStats(1, 'default');

        self::assertSame('v2.1.0', $stats['cache_version']);
        self::assertSame('healthy', $stats['status']);
        self::assertArrayHasKey('pending_actions_count', $stats);
        self::assertArrayHasKey('synced_actions_count', $stats);
    }
}
