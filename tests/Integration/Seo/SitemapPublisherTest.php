<?php

declare(strict_types=1);

namespace Tests\Integration\Seo;

use App\Seo\SitemapPublisher;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class SitemapPublisherTest extends TestCase
{
    private string $tempDir;
    private SitemapPublisher $publisher;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/sitemap_test_' . bin2hex(random_bytes(4));
        $this->publisher = new SitemapPublisher($this->tempDir);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
    }

    public function testPublishAndGetSitemap(): void
    {
        $tenantId = 1;
        $content = '<?xml version="1.0"?><urlset></urlset>';

        $this->assertFalse($this->publisher->exists($tenantId));
        $this->assertNull($this->publisher->get($tenantId));

        $this->publisher->publish($tenantId, 'sitemap.xml', $content);

        $this->assertTrue($this->publisher->exists($tenantId));
        $this->assertSame($content, $this->publisher->get($tenantId));
    }

    public function testAtomicUpdateRetainsDataOnSubsequentWrite(): void
    {
        $tenantId = 2;
        $initialContent = '<urlset><url><loc>first</loc></url></urlset>';
        $updatedContent = '<urlset><url><loc>second</loc></url></urlset>';

        $this->publisher->publish($tenantId, 'sitemap.xml', $initialContent);
        $this->assertSame($initialContent, $this->publisher->get($tenantId));

        $this->publisher->publish($tenantId, 'sitemap.xml', $updatedContent);
        $this->assertSame($updatedContent, $this->publisher->get($tenantId));
    }

    public function testTenantIsolation(): void
    {
        $tenantA = 10;
        $tenantB = 20;

        $this->publisher->publish($tenantA, 'sitemap.xml', 'tenant A sitemap');
        $this->publisher->publish($tenantB, 'sitemap.xml', 'tenant B sitemap');

        $this->assertSame('tenant A sitemap', $this->publisher->get($tenantA));
        $this->assertSame('tenant B sitemap', $this->publisher->get($tenantB));
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
