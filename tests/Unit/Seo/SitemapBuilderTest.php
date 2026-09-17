<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\SitemapBuilder;
use App\Seo\SitemapEntry;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class SitemapBuilderTest extends TestCase
{
    private SitemapBuilder $builder;

    protected function setUp(): void
    {
        $this->builder = new SitemapBuilder(45000);
    }

    public function testBuildUrlsetXmlRendersValidXml(): void
    {
        $entries = [
            new SitemapEntry('https://forum.test/', '2026-09-12', 'daily', 1.0),
            new SitemapEntry('https://forum.test/threads/1', '2026-09-11', 'weekly', 0.8),
        ];

        $xml = $this->builder->buildUrlsetXml($entries);

        $this->assertStringContainsString('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $xml);
        $this->assertStringContainsString('<loc>https://forum.test/</loc>', $xml);
        $this->assertStringContainsString('<lastmod>2026-09-12</lastmod>', $xml);
        $this->assertStringContainsString('<changefreq>daily</changefreq>', $xml);
        $this->assertStringContainsString('<priority>1.0</priority>', $xml);
        $this->assertStringContainsString('<loc>https://forum.test/threads/1</loc>', $xml);
        $this->assertStringContainsString('</urlset>', $xml);
    }

    public function testBuildUrlsetXmlEscapesSpecialCharacters(): void
    {
        $entries = [
            new SitemapEntry('https://forum.test/threads?cat=1&sort=desc'),
        ];

        $xml = $this->builder->buildUrlsetXml($entries);

        $this->assertStringContainsString('https://forum.test/threads?cat=1&amp;sort=desc', $xml);
        $this->assertStringNotContainsString('&sort=', $xml);
    }

    public function testBuildIndexXmlRendersValidSitemapIndex(): void
    {
        $shards = [
            'https://forum.test/storage/seo/sitemaps/1/sitemap_1.xml',
            'https://forum.test/storage/seo/sitemaps/1/sitemap_2.xml',
        ];

        $xml = $this->builder->buildIndexXml($shards, '2026-09-12');

        $this->assertStringContainsString('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        $this->assertStringContainsString('<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $xml);
        $this->assertStringContainsString('<loc>https://forum.test/storage/seo/sitemaps/1/sitemap_1.xml</loc>', $xml);
        $this->assertStringContainsString('<lastmod>2026-09-12</lastmod>', $xml);
        $this->assertStringContainsString('</sitemapindex>', $xml);
    }
}
