<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Repositories\PostbitAuthorStatsRepositoryInterface;
use App\Services\PostbitAuthorStatsEnricher;
use PHPUnit\Framework\TestCase;

final class PostbitAuthorStatsEnricherTest extends TestCase
{
    public function testEnrichBatchDelegatesToRepository(): void
    {
        $mockRepo = $this->createMock(PostbitAuthorStatsRepositoryInterface::class);
        $mockRepo->expects($this->once())
            ->method('fetchAuthorStatsBatch')
            ->with([10, 20], 5, false)
            ->willReturn([
                10 => ['user_id' => 10, 'anime_count' => 15],
                20 => ['user_id' => 20, 'anime_count' => 30],
            ]);

        $enricher = new PostbitAuthorStatsEnricher($mockRepo);
        $result = $enricher->enrichBatch([10, 20], 5, false);

        $this->assertArrayHasKey(10, $result);
        $this->assertArrayHasKey(20, $result);
        $this->assertSame(15, $result[10]['anime_count']);
        $this->assertSame(30, $result[20]['anime_count']);
    }
}
