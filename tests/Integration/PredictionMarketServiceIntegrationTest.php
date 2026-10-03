<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\FileLoader;
use App\Core\Path;
use App\Database\Connection;
use App\Infrastructure\Persistence\DatabaseAdvancedPollRepository;
use App\Services\PredictionMarketService;
use PHPUnit\Framework\TestCase;

final class PredictionMarketServiceIntegrationTest extends TestCase
{
    private Connection $connection;
    private PredictionMarketService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = FileLoader::load(Path::base('database/migrations/137_create_advanced_polls_tables.php'));
        $migration->up($pdo);

        $pdo->exec("DELETE FROM poll_predictions WHERE tenant_id = 'default'");

        $repo = new DatabaseAdvancedPollRepository($this->connection);
        $this->service = new PredictionMarketService($repo);
    }

    public function testPlacePredictionAndGetPool(): void
    {
        $this->service->placePrediction(1, 100, 10, 100, 'default');
        $this->service->placePrediction(2, 100, 10, 100, 'default');
        $this->service->placePrediction(3, 100, 20, 200, 'default');

        $pool = $this->service->getPredictionPool(100, 'default');
        self::assertSame(100, $pool['poll_id']);
        self::assertSame(400, $pool['total_pool']);
        self::assertSame(200, $pool['options'][10]['total_wager']);
        self::assertSame(50.0, $pool['options'][10]['percentage']);
        self::assertSame(2.0, $pool['options'][10]['multiplier']);
    }

    public function testResolvePrediction(): void
    {
        $this->service->placePrediction(1, 100, 10, 100, 'default');
        $this->service->placePrediction(2, 100, 20, 300, 'default');

        $resolution = $this->service->resolvePrediction(100, 10, 'default');
        self::assertSame(100, $resolution['poll_id']);
        self::assertSame(10, $resolution['winning_option_id']);
        self::assertSame(400, $resolution['total_pool']);
        self::assertSame(1, $resolution['winners_count']);
        self::assertSame(400, $resolution['payouts_distributed']);
    }
}
