<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use App\Http\Controllers\Admin\AdminSeoAuditController;
use App\Http\Psr7Request;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Seo\SitemapPublisher;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class AdminSeoAuditControllerTest extends TestCase
{
    private string $tempDir;
    private SitemapPublisher $publisher;
    private AdminSeoAuditController $controller;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/admin_seo_audit_' . bin2hex(random_bytes(4));
        $this->publisher = new SitemapPublisher($this->tempDir);

        $translator = new Translator('tr', 'tr');
        $responder = new AdminResponder(new TemplateEngine(), $translator);

        $this->controller = new AdminSeoAuditController($responder, $translator, $this->publisher);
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

    public function testIndexReturnsJsonAuditData(): void
    {
        $request = (new Psr7Request('GET', '/admin/seo/audit?format=json'))
            ->withHeader('Accept', 'application/json')
            ->withAttribute('tenant_id', 1);

        $response = $this->controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);

        $this->assertSame(1, $data['tenant_id']);
        $this->assertArrayHasKey('sitemap', $data);
        $this->assertArrayHasKey('issues', $data);
        $this->assertFalse($data['sitemap']['exists']);
    }

    public function testRunAuditDetectsHealthyWhenSitemapExists(): void
    {
        $this->publisher->publish(1, 'sitemap.xml', '<urlset></urlset>');

        $request = (new Psr7Request('POST', '/admin/seo/audit/run'))
            ->withAttribute('tenant_id', 1);

        $response = $this->controller->runAudit($request);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);

        $this->assertTrue($data['success']);
        $this->assertSame(0, $data['issues_count']);
        $this->assertSame('healthy', $data['data']['status']);
    }
}
