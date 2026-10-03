<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\StructuredDataBuilder;
use PHPUnit\Framework\TestCase;

final class StructuredDataAggregateRatingTest extends TestCase
{
    private StructuredDataBuilder $builder;

    protected function setUp(): void
    {
        $this->builder = new StructuredDataBuilder();
    }

    public function testAggregateRatingIncludedWhenRatingCountIsAtLeastFive(): void
    {
        $thread = [
            'id' => 1,
            'title' => 'High Rated Topic',
            'rating_count' => 5,
            'rating_sum' => 20,
        ];

        $schema = $this->builder->buildThreadPosting($thread, [], 'http://localhost');

        self::assertArrayHasKey('aggregateRating', $schema);
        self::assertSame('AggregateRating', $schema['aggregateRating']['@type']);
        self::assertSame(4.0, (float)$schema['aggregateRating']['ratingValue']);
        self::assertSame(5, $schema['aggregateRating']['ratingCount']);
        self::assertSame(5, $schema['aggregateRating']['bestRating']);
        self::assertSame(1, $schema['aggregateRating']['worstRating']);
    }

    public function testAggregateRatingExcludedWhenRatingCountIsLessThanFive(): void
    {
        $thread = [
            'id' => 2,
            'title' => 'Low Rated Topic',
            'rating_count' => 4,
            'rating_sum' => 16,
        ];

        $schema = $this->builder->buildThreadPosting($thread, [], 'http://localhost');

        self::assertArrayNotHasKey('aggregateRating', $schema);
    }
}
