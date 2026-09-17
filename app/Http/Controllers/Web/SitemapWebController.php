<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Core\Config;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Seo\SitemapGenerator;
use App\Seo\SitemapPublisher;

final class SitemapWebController
{
    private string $baseUrl;
    private SitemapGenerator $generator;
    private SitemapPublisher $publisher;

    public function __construct(
        ?SitemapGenerator $generator = null,
        string $baseUrl = '',
        ?SitemapPublisher $publisher = null
    ) {
        $this->baseUrl = $baseUrl !== ''
            ? rtrim($baseUrl, '/')
            : rtrim((string)Config::get('app.url', 'http://localhost'), '/');

        if ($publisher !== null) {
            $this->publisher = $publisher;
        } elseif (function_exists('app') && app()->has(SitemapPublisher::class)) {
            $this->publisher = app(SitemapPublisher::class);
        } else {
            $this->publisher = new SitemapPublisher();
        }

        if ($generator !== null) {
            $this->generator = $generator;
        } elseif (function_exists('app') && app()->has(SitemapGenerator::class)) {
            $this->generator = app(SitemapGenerator::class);
        } else {
            $this->generator = new SitemapGenerator(null, $this->baseUrl);
        }
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tenantId = (int)($request->getAttribute('tenant_id') ?? 1);
        $cached = $this->publisher->get($tenantId, 'sitemap.xml');

        if ($cached !== null) {
            return new Psr7Response(200, [
                'Content-Type' => 'application/xml; charset=UTF-8',
                'Cache-Control' => 'public, max-age=3600',
            ], $cached);
        }

        $xml = $this->generator->generate();
        $this->publisher->publish($tenantId, 'sitemap.xml', $xml);

        return new Psr7Response(200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ], $xml);
    }

    public function robots(Psr7Request $request): Psr7Response
    {
        $sitemapPath = route_path('seo.sitemap');
        $sitemapUrl = $this->baseUrl !== '' ? $this->baseUrl . $sitemapPath : route('seo.sitemap');
        $adminDir = function_exists('admin_dir') ? admin_dir() : (function_exists('admin_prefix') ? admin_prefix() : 'admin');
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /' . trim($adminDir, '/') . '/',
            'Disallow: /api/',
            'Disallow: /auth/',
            '',
            'Sitemap: ' . $sitemapUrl,
        ];
        $content = implode("\n", $lines) . "\n";

        return new Psr7Response(200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=86400',
        ], $content);
    }
}
