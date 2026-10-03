<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Contracts\SearchEngineInterface;
use App\Infrastructure\Services\UnifiedSearchAdapter;
use PHPUnit\Framework\TestCase;

final class UnifiedSearchAdapterTest extends TestCase
{
    public function testEmptyQueryReturnsEmptyResults(): void
    {
        $mockEngine = $this->createMock(SearchEngineInterface::class);
        $mockEngine->method('isEnabled')->willReturn(false);

        $adapter = new UnifiedSearchAdapter($mockEngine);
        $result = $adapter->query('', 'default');

        self::assertSame(0, $result['total']);
        self::assertSame([], $result['items']);
        self::assertSame('none', $result['engine']);
    }

    public function testMeilisearchResultsAreFilteredByVisibility(): void
    {
        $mockEngine = $this->createMock(SearchEngineInterface::class);
        $mockEngine->method('isEnabled')->willReturn(true);
        $mockEngine->method('isHealthy')->willReturn(true);
        $mockEngine->method('search')->willReturn([
            ['id' => 1, 'title' => 'Alpha Thread', 'tenant_id' => 'tenant_alpha', 'status' => 1],
            ['id' => 2, 'title' => 'Beta Thread', 'tenant_id' => 'tenant_beta', 'status' => 1],
        ]);

        $adapter = new UnifiedSearchAdapter($mockEngine);
        $result = $adapter->query('Thread', 'tenant_alpha', 1, 2);

        self::assertSame('meilisearch', $result['engine']);
        self::assertSame(1, $result['total']);
        self::assertSame('tenant_alpha', $result['items'][0]['tenant_id']);
    }
}
