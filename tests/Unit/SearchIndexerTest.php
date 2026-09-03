<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Thread;
use App\Search\SearchManager;
use PHPUnit\Framework\TestCase;

class SearchIndexerTest extends TestCase
{
    public function testSqlSearchFallback(): void
    {
        $thread1 = new Thread();
        $thread1->id = 1;
        $thread1->title = 'Laravel vs Symfony';

        $thread2 = new Thread();
        $thread2->id = 2;
        $thread2->title = 'PHP 8.3 Features';

        $mockStore = $this->createMock(EntityStoreInterface::class);
        $mockStore->expects($this->once())
            ->method('findBy')
            ->willReturn([$thread1, $thread2]);

        $searchManager = new SearchManager(null, $mockStore, null, true);
        $results = $searchManager->search('threads', 'PHP', 10);

        $this->assertCount(1, $results);
        $this->assertEquals('PHP 8.3 Features', $results[0]['title']);
        $this->assertSame('PHP 8.3 Features', $results[0]['highlight']['title']);
    }

    public function testSearchManagerHealthCheck(): void
    {
        $mockStore = $this->createMock(EntityStoreInterface::class);
        $searchManager = new SearchManager(null, $mockStore, null, true);
        $this->assertTrue($searchManager->isHealthy());
    }
}
