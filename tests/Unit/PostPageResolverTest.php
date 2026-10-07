<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\PostPageResolver;
use PHPUnit\Framework\TestCase;

final class PostPageResolverTest extends TestCase
{
    public function testCalculatePageFromSequenceDefaultPerPage(): void
    {
        self::assertSame(1, PostPageResolver::calculatePageFromSequence(1, 20));
        self::assertSame(1, PostPageResolver::calculatePageFromSequence(10, 20));
        self::assertSame(1, PostPageResolver::calculatePageFromSequence(20, 20));
        self::assertSame(2, PostPageResolver::calculatePageFromSequence(21, 20));
        self::assertSame(2, PostPageResolver::calculatePageFromSequence(40, 20));
        self::assertSame(3, PostPageResolver::calculatePageFromSequence(41, 20));
    }

    public function testCalculatePageFromSequenceCustomPerPage(): void
    {
        self::assertSame(1, PostPageResolver::calculatePageFromSequence(1, 10));
        self::assertSame(1, PostPageResolver::calculatePageFromSequence(10, 10));
        self::assertSame(2, PostPageResolver::calculatePageFromSequence(11, 10));
        self::assertSame(2, PostPageResolver::calculatePageFromSequence(15, 10));
        self::assertSame(4, PostPageResolver::calculatePageFromSequence(100, 25));
        self::assertSame(5, PostPageResolver::calculatePageFromSequence(101, 25));
    }

    public function testEdgeCasesSequenceAndPerPage(): void
    {
        self::assertSame(1, PostPageResolver::calculatePageFromSequence(0, 20));
        self::assertSame(1, PostPageResolver::calculatePageFromSequence(-5, 20));
        self::assertSame(5, PostPageResolver::calculatePageFromSequence(5, 0));
        self::assertSame(5, PostPageResolver::calculatePageFromSequence(5, -10));
    }

    public function testResolvePerPageFromSettings(): void
    {
        $settingsWithCustom = new class () {
            public function get(string $key): mixed
            {
                return $key === 'threads_per_page' ? 15 : null;
            }
        };

        $settingsWithInvalid = new class () {
            public function get(string $key): mixed
            {
                return $key === 'threads_per_page' ? 'invalid' : null;
            }
        };

        self::assertSame(15, PostPageResolver::resolvePerPage($settingsWithCustom, 20));
        self::assertSame(20, PostPageResolver::resolvePerPage($settingsWithInvalid, 20));
        self::assertSame(20, PostPageResolver::resolvePerPage(null, 20));
        self::assertSame(30, PostPageResolver::resolvePerPage(null, 30));
    }

    public function testResolvePageForPostWithMockRepository(): void
    {
        $mockPosts = new class () {
            public function count(array $criteria = []): int
            {
                $postIdCriteria = $criteria['id'] ?? [];
                $lte = $postIdCriteria['<='] ?? 0;
                if ($lte === 45) {
                    return 25;
                }
                return 1;
            }
        };

        $settings = new class () {
            public function get(string $key): mixed
            {
                return 10;
            }
        };

        self::assertSame(3, PostPageResolver::resolvePageForPost(1, 45, $mockPosts, $settings));
        self::assertSame(1, PostPageResolver::resolvePageForPost(1, 1, $mockPosts, $settings));
        self::assertSame(1, PostPageResolver::resolvePageForPost(0, 45, $mockPosts, $settings));
        self::assertSame(1, PostPageResolver::resolvePageForPost(1, 0, $mockPosts, $settings));
    }
}
