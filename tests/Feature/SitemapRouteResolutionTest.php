<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Seo\SitemapGenerator;
use PHPUnit\Framework\TestCase;

final class SitemapRouteResolutionTest extends TestCase
{
    public function testSitemapUrlsMatchValidRoutePatterns(): void
    {
        $cat = new Category();
        $cat->id = 5;
        $cat->name = 'Tech';
        $cat->slug = 'tech';
        $cat->is_active = true;

        $thread = new Thread();
        $thread->id = 12;
        $thread->title = 'Laravel vs Frameworks';
        $thread->slug = 'laravel-vs-frameworks';
        $thread->category_id = 5;
        $thread->views = 100;
        $thread->created_at = '2026-10-01 10:00:00';
        $thread->updated_at = '2026-10-02 12:00:00';

        $em = $this->createMock(EntityStoreInterface::class);
        $em->method('findAll')->willReturnCallback(function (string $class) use ($cat, $thread) {
            if ($class === Category::class) {
                return [$cat];
            }
            if ($class === Thread::class) {
                return [$thread];
            }
            return [];
        });

        $generator = new SitemapGenerator($em, 'http://localhost:8080');
        $xml = $generator->generate();

        self::assertStringContainsString('<?xml', $xml);
        self::assertStringContainsString('<urlset', $xml);
        self::assertStringContainsString('/category/tech', $xml);
        self::assertStringContainsString('/thread/laravel-vs-frameworks', $xml);
    }
}
