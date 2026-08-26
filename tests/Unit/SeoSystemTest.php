<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Psr7Request;
use App\Seo\RobotsController;
use App\Seo\SitemapGenerator;
require_once __DIR__ . '/../../database/seeders/DatabaseSeeder.php';
use Database\Seeders\DatabaseSeeder;

final class SeoSystemTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;

    public function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'memory']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $seeder = new DatabaseSeeder();
        $seeder->run($this->em);
    }

    public function testSitemapGeneratorCreatesValidXml(): void
    {
        $generator = new SitemapGenerator($this->em, 'http://testforum.local');
        $xml = $generator->generate();

        assert(str_contains($xml, '<?xml version="1.0" encoding="UTF-8"?>'), 'XML declaration should be present');
        assert(str_contains($xml, '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'), 'Urlset root element should be present');
        assert(str_contains($xml, '<loc>http://testforum.local/</loc>'), 'Homepage URL should be present');
        assert(str_contains($xml, '<loc>http://testforum.local/category/'), 'Category URLs should be generated');
        assert(str_contains($xml, '<loc>http://testforum.local/thread/'), 'Thread URLs should be generated');

        $sitemapFile = __DIR__ . '/../../public/sitemap.xml';
        assert(file_exists($sitemapFile), 'Sitemap XML file should be output to public directory');
    }

    public function testRobotsControllerReturnsValidResponse(): void
    {
        $controller = new RobotsController();
        $request = new Psr7Request('GET', '/robots.txt');
        $response = $controller->index($request);

        assert($response->getStatusCode() === 200, 'RobotsController should return 200 OK');
        assert($response->getHeaderLine('Content-Type') === 'text/plain; charset=UTF-8', 'Content-Type should be text/plain');

        $body = (string)$response->getBody();
        assert(str_contains($body, 'User-agent: *'), 'Robots.txt should specify User-agent');
        assert(str_contains($body, 'Disallow: /admin/'), 'Robots.txt should disallow /admin/');
        assert(str_contains($body, 'Sitemap: http://localhost:8080/sitemap.xml'), 'Robots.txt should specify sitemap URL');
    }
}
