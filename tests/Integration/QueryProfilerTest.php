<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\QueryProfiler;
use App\Database\Schema\Blueprint;
use App\Database\Schema\Schema;
use PDO;
use PHPUnit\Framework\TestCase;

final class QueryProfilerTest extends TestCase
{
    private QueryProfiler $profiler;

    protected function setUp(): void
    {
        $this->profiler = QueryProfiler::getInstance();
        $this->profiler->reset();
        $this->profiler->setEnabled(true);
        $this->profiler->setSlowThreshold(50.0);
        $this->profiler->setNPlusOneThreshold(3);
    }

    protected function tearDown(): void
    {
        $this->profiler->reset();
        $this->profiler->setEnabled(false);
    }

    public function testProfilerRecordsQueriesAndCalculatesSummary(): void
    {
        $this->profiler->record('SELECT * FROM users WHERE id = 1', 10.5);
        $this->profiler->record('SELECT * FROM posts WHERE id = 2', 65.2);

        self::assertSame(2, $this->profiler->getQueryCount());
        self::assertEqualsWithDelta(75.7, $this->profiler->getTotalDuration(), 0.01);

        $summary = $this->profiler->getSummary();
        self::assertSame(2, $summary['query_count']);
        self::assertSame(1, $summary['slow_query_count']);
        self::assertSame(0, $summary['n_plus_one_count']);
    }

    public function testSlowQueriesAreDetectedAccurately(): void
    {
        $this->profiler->record('SELECT * FROM threads WHERE id = 1', 20.0);
        $this->profiler->record('SELECT * FROM threads WHERE id = 2', 55.0);
        $this->profiler->record('SELECT * FROM threads WHERE id = 3', 120.0);

        $slow = $this->profiler->getSlowQueries(50.0);
        self::assertCount(2, $slow);
        self::assertSame('SELECT * FROM threads WHERE id = 2', $slow[0]['sql']);
        self::assertSame('SELECT * FROM threads WHERE id = 3', $slow[1]['sql']);
    }

    public function testNPlusOnePatternsAreIdentified(): void
    {
        $this->profiler->record('SELECT * FROM categories WHERE id = 1', 2.0);
        $this->profiler->record('SELECT * FROM categories WHERE id = 2', 2.1);
        $this->profiler->record('SELECT * FROM categories WHERE id = 3', 2.2);
        $this->profiler->record('SELECT * FROM settings WHERE name = "site_url"', 1.5);

        $detected = $this->profiler->detectNPlusOne(3);
        self::assertCount(1, $detected);
        self::assertSame(3, $detected[0]['count']);
        self::assertTrue($detected[0]['is_n_plus_one']);
        self::assertStringContainsString('SELECT * FROM categories WHERE id = ?', $detected[0]['pattern']);
    }

    public function testQueryNormalizerStripsLiteralsAndInClauses(): void
    {
        $query1 = "SELECT * FROM users WHERE id = 42 AND status = 'active'";
        $query2 = "SELECT * FROM users WHERE id = 99 AND status = 'pending'";

        $normalized1 = $this->profiler->normalizeQuery($query1);
        $normalized2 = $this->profiler->normalizeQuery($query2);

        self::assertSame($normalized1, $normalized2);
        self::assertSame("SELECT * FROM users WHERE id = ? AND status = ?", $normalized1);
    }

    public function testConnectionPdoIntegrationProfilesRealQueries(): void
    {
        $pdo = new PDO('sqlite::memory:');
        (new Schema($pdo))->create('test_items', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
        });

        $connection = new Connection($pdo);
        $activePdo = $connection->getPdo();

        $stmt1 = $activePdo->prepare('INSERT INTO test_items (name) VALUES (:name)');
        $stmt1->execute(['name' => 'First']);

        $stmt2 = $activePdo->prepare('SELECT * FROM test_items WHERE name = :name');
        $stmt2->execute(['name' => 'First']);

        self::assertGreaterThanOrEqual(2, $this->profiler->getQueryCount());
    }

    public function testExplainHelperReturnsPlanForSelect(): void
    {
        $pdo = new PDO('sqlite::memory:');
        (new Schema($pdo))->create('test_table', function (Blueprint $table): void {
            $table->id();
            $table->string('title')->nullable();
        });

        $plan = $this->profiler->explain($pdo, 'SELECT * FROM test_table WHERE id = 1');
        self::assertIsArray($plan);
        self::assertNotEmpty($plan);

        $insertPlan = $this->profiler->explain($pdo, 'INSERT INTO test_table (title) VALUES ("test")');
        self::assertNull($insertPlan);
    }

    public function testGroupedQueriesAggregatesMetricsAndMemoryDelta(): void
    {
        $this->profiler->record('SELECT * FROM users WHERE id = 1', 10.0, [], 1024);
        $this->profiler->record('SELECT * FROM users WHERE id = 2', 20.0, [], 2048);
        $this->profiler->record('SELECT * FROM posts WHERE id = 1', 5.0, [], 512);

        $grouped = $this->profiler->getGroupedQueries();
        self::assertCount(2, $grouped);

        $userGroup = null;
        foreach ($grouped as $g) {
            if (str_contains($g['pattern'], 'users')) {
                $userGroup = $g;
                break;
            }
        }

        self::assertNotNull($userGroup);
        self::assertSame(2, $userGroup['count']);
        self::assertEqualsWithDelta(30.0, $userGroup['total_duration_ms'], 0.01);
        self::assertEqualsWithDelta(15.0, $userGroup['avg_duration_ms'], 0.01);
        self::assertEqualsWithDelta(10.0, $userGroup['min_duration_ms'], 0.01);
        self::assertEqualsWithDelta(20.0, $userGroup['max_duration_ms'], 0.01);
        self::assertSame(3072, $userGroup['total_memory_delta']);

        $summary = $this->profiler->getSummary();
        self::assertSame(3584, $summary['total_memory_delta']);
    }

    public function testAutoExplainAttachesPlanToSlowQuery(): void
    {
        $pdo = new PDO('sqlite::memory:');
        (new Schema($pdo))->create('test_items', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
        });

        $this->profiler->attach($pdo);
        $this->profiler->setAutoExplainSlow(true);
        $this->profiler->setSlowThreshold(10.0);

        $this->profiler->record('SELECT * FROM test_items WHERE id = 1', 15.0);

        $queries = $this->profiler->getQueries();
        self::assertCount(1, $queries);
        self::assertTrue($queries[0]['is_slow']);
        self::assertIsArray($queries[0]['explain']);
    }

    public function testConnectionReadWriteAndStatementCaching(): void
    {
        $pdo = new PDO('sqlite::memory:');
        (new Schema($pdo))->create('test_data', function (Blueprint $table): void {
            $table->id();
            $table->string('value')->nullable();
        });

        $connection = new Connection($pdo);
        self::assertSame($pdo, $connection->forRead());
        self::assertSame($pdo, $connection->forWrite());

        $stmt1 = $connection->prepareCached('SELECT * FROM test_data WHERE id = :id');
        $stmt2 = $connection->prepareCached('SELECT * FROM test_data WHERE id = :id');

        self::assertSame($stmt1, $stmt2);
        self::assertSame(1, $connection->getStatementCacheSize());

        $connection->clearStatementCache();
        self::assertSame(0, $connection->getStatementCacheSize());
    }
}
