<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Application\Contracts\SimilarTopicFinderInterface;
use App\Seo\RelatedTopicsSuggester;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class RelatedTopicsSuggesterTest extends TestCase
{
    public function testSuggestFiltersCurrentThreadAndRespectsLimit(): void
    {
        $mockFinder = new class () implements SimilarTopicFinderInterface {
            public function findSimilar(string $title, int $limit = 5): array
            {
                return [
                    ['id' => 10, 'title' => 'Thread 10'],
                    ['id' => 42, 'title' => 'Current Thread (42)'],
                    ['id' => 30, 'title' => 'Thread 30'],
                    ['id' => 50, 'title' => 'Thread 50'],
                ];
            }

            public function calculateSimilarity(string $source, string $target): float
            {
                return 0.8;
            }
        };

        $suggester = new RelatedTopicsSuggester($mockFinder);
        $results = $suggester->suggest(42, 'Test Title', 2);

        $this->assertCount(2, $results);
        $this->assertSame(10, $results[0]['id']);
        $this->assertSame(30, $results[1]['id']);
    }

    public function testSuggestReturnsEmptyOnEmptyTitle(): void
    {
        $mockFinder = new class () implements SimilarTopicFinderInterface {
            public function findSimilar(string $title, int $limit = 5): array
            {
                return [['id' => 1]];
            }

            public function calculateSimilarity(string $source, string $target): float
            {
                return 0.0;
            }
        };

        $suggester = new RelatedTopicsSuggester($mockFinder);
        $this->assertSame([], $suggester->suggest(1, '   '));
    }
}
