<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Seo\SitemapGenerator;
use PHPUnit\Framework\TestCase;

final class SitemapShardingTest extends TestCase
{
    public function testSitemapShardsCorrectlyWhenThresholdIsExceeded(): void
    {
        $store = new \Tests\Support\FakeEntityStore();

        $cat1 = new Category();
        $cat1->id = 1;
        $cat1->slug = 'general';
        $store->save($cat1);

        $cat2 = new Category();
        $cat2->id = 2;
        $cat2->slug = 'tech';
        $store->save($cat2);

        for ($i = 1; $i <= 10; $i++) {
            $t = new Thread();
            $t->id = $i;
            $t->created_at = '2026-09-01 10:00:00';
            $t->updated_at = '2026-09-02 11:00:00';
            $store->save($t);
        }

        $generator = new SitemapGenerator($store, 'https://forum.test');
        $shards = $generator->generateShards(5);

        self::assertCount(3, $shards);
        self::assertArrayHasKey('sitemap-threads-1.xml', $shards);
        self::assertArrayHasKey('sitemap-threads-2.xml', $shards);
        self::assertArrayHasKey('sitemap-threads-3.xml', $shards);

        foreach ($shards as $filename => $shardXml) {
            self::assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $shardXml);
            self::assertStringContainsString('<loc>https://forum.test', $shardXml);
            self::assertStringContainsString('<lastmod>', $shardXml);
        }

        $indexXml = $generator->generate(5);
        self::assertStringContainsString('<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $indexXml);
        self::assertStringContainsString('<loc>https://forum.test/sitemap-threads-1.xml</loc>', $indexXml);
        self::assertStringContainsString('<loc>https://forum.test/sitemap-threads-2.xml</loc>', $indexXml);
        self::assertStringContainsString('<loc>https://forum.test/sitemap-threads-3.xml</loc>', $indexXml);
    }
}
