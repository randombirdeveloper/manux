<?php

declare(strict_types=1);

namespace Tests\Integration\Search;

use App\Application\Contracts\SearchEngineInterface;
use App\Application\Contracts\SearchFallbackInterface;
use App\Application\Contracts\SearchQueryRecorderInterface;
use App\Search\SearchManager;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class SearchManagerFallbackIntegrationTest extends TestCase
{
    private FakeEntityStore $store;

    protected function setUp(): void
    {
        $this->store = new FakeEntityStore();
    }

    public function testPrimaryDriverReturnsResultsDirectly(): void
    {
        $driver = $this->createMock(SearchEngineInterface::class);
        $driver->method('isEnabled')->willReturn(true);
        $driver->method('isHealthy')->willReturn(true);
        $driver->method('search')->with('threads', 'php', 10)->willReturn([
            ['id' => 1, 'title' => 'PHP Modernization'],
        ]);

        $recorder = $this->createMock(SearchQueryRecorderInterface::class);
        $recorder->expects(self::once())->method('record')->with('threads', 'php', 1);

        $manager = new SearchManager(
            driver: $driver,
            store: $this->store,
            fallbackToSql: true,
            queryRecorder: $recorder
        );

        $results = $manager->search('threads', 'php', 10);

        self::assertCount(1, $results);
        self::assertSame('PHP Modernization', $results[0]['title']);
    }

    public function testFallbackToSqlWhenDriverFailsOrReturnsEmpty(): void
    {
        $driver = $this->createMock(SearchEngineInterface::class);
        $driver->method('isEnabled')->willReturn(true);
        $driver->method('isHealthy')->willReturn(true);
        $driver->method('search')->willReturn([]);

        $fallback = $this->createMock(SearchFallbackInterface::class);
        $fallback->expects(self::once())
            ->method('search')
            ->with('threads', 'architecture', 20)
            ->willReturn([
                ['id' => 5, 'title' => 'Software Architecture', 'highlight' => ['title' => 'Architecture']],
            ]);

        $recorder = $this->createMock(SearchQueryRecorderInterface::class);
        $recorder->expects(self::once())->method('record')->with('threads', 'architecture', 1);

        $manager = new SearchManager(
            driver: $driver,
            store: $this->store,
            fallbackToSql: true,
            databaseFallback: $fallback,
            queryRecorder: $recorder
        );

        $results = $manager->search('threads', 'architecture', 20);

        self::assertCount(1, $results);
        self::assertSame(5, $results[0]['id']);
    }

    public function testIndexBatchChunksDocumentsAppropriately(): void
    {
        $driver = $this->createMock(SearchEngineInterface::class);
        $driver->method('isEnabled')->willReturn(true);

        $documents = [];
        for ($i = 1; $i <= 25; $i++) {
            $documents[] = ['id' => $i, 'title' => "Topic {$i}"];
        }

        $invocations = [];
        $driver->expects(self::exactly(3))
            ->method('bulkIndex')
            ->willReturnCallback(function (string $index, array $batch) use (&$invocations): bool {
                $invocations[] = count($batch);
                return true;
            });

        $manager = new SearchManager(driver: $driver, store: $this->store);
        $success = $manager->indexBatch('threads', $documents, 10);

        self::assertTrue($success);
        self::assertSame([10, 10, 5], $invocations);
    }
}
