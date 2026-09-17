<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use App\Http\Controllers\Web\SitemapWebController;
use App\Http\Psr7Request;
use App\Seo\SitemapPublisher;
use PHPUnit\Framework\TestCase;

final class SitemapWebControllerTest extends TestCase
{
    private string $tempDir;
    private SitemapPublisher $publisher;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/sitemap_ctrl_' . bin2hex(random_bytes(4));
        $this->publisher = new SitemapPublisher($this->tempDir);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $items = scandir($this->tempDir);
            if ($items !== false) {
                foreach ($items as $item) {
                    if ($item === '.' || $item === '..') {
                        continue;
                    }
                    $sub = $this->tempDir . '/' . $item;
                    if (is_dir($sub)) {
                        $subItems = scandir($sub);
                        if ($subItems !== false) {
                            foreach ($subItems as $si) {
                                if ($si !== '.' && $si !== '..') {
                                    unlink($sub . '/' . $si);
                                }
                            }
                        }
                        rmdir($sub);
                    } else {
                        unlink($sub);
                    }
                }
            }
            rmdir($this->tempDir);
        }
    }

    public function testIndexServesCachedSitemapWhenAvailable(): void
    {
        $cachedXml = '<?xml version="1.0"?><urlset><url><loc>https://forum.test/cached</loc></url></urlset>';
        $this->publisher->publish(1, 'sitemap.xml', $cachedXml);

        $controller = new SitemapWebController(null, 'https://forum.test', $this->publisher);
        $request = (new Psr7Request('GET', route_path('seo.sitemap')))->withAttribute('tenant_id', 1);

        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/xml; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        $this->assertSame($cachedXml, (string)$response->getBody());
    }

    public function testRobotsReturnsValidFormat(): void
    {
        $controller = new SitemapWebController(null, 'https://forum.test', $this->publisher);
        $request = new Psr7Request('GET', route_path('seo.robots'));

        $response = $controller->robots($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text/plain; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('Sitemap: https://forum.test/sitemap.xml', (string)$response->getBody());
    }
}
