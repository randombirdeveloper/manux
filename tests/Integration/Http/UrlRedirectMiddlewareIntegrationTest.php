<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use App\Http\Middlewares\UrlRedirectMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Infrastructure\Persistence\DatabaseUrlRedirectRepository;
use App\Tenancy\TenantContext;
use PDO;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

final class UrlRedirectMiddlewareIntegrationTest extends TestCase
{
    public function testRedirectsMatchingSourcePathWith301(): void
    {
        TenantContext::setTenantId('default');
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE url_redirects (id INTEGER PRIMARY KEY, tenant_id TEXT, source_path TEXT, target_path TEXT, status_code INTEGER, hits INTEGER, last_hit_at DATETIME)');
        $pdo->exec("INSERT INTO url_redirects (id, tenant_id, source_path, target_path, status_code, hits) VALUES (1, 'default', '/old-topic-slug', '/threads/new-topic-slug', 301, 0)");

        $repo = new DatabaseUrlRedirectRepository($pdo);
        $middleware = new UrlRedirectMiddleware($repo);
        $request = new Psr7Request('GET', '/old-topic-slug');

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->never())->method('handle');

        $response = $middleware->process($request, $handler);

        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame('/threads/new-topic-slug', $response->getHeaderLine('Location'));

        $hits = (int)$pdo->query('SELECT hits FROM url_redirects WHERE id = 1')->fetchColumn();
        $this->assertSame(1, $hits);
    }

    public function testPassesThroughWhenNoRedirectMatches(): void
    {
        TenantContext::setTenantId('default');
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE url_redirects (id INTEGER PRIMARY KEY, tenant_id TEXT, source_path TEXT, target_path TEXT, status_code INTEGER, hits INTEGER, last_hit_at DATETIME)');

        $repo = new DatabaseUrlRedirectRepository($pdo);
        $middleware = new UrlRedirectMiddleware($repo);
        $request = new Psr7Request('GET', '/existing-page');

        $fallbackResponse = new Psr7Response(200, [], 'ok');
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->once())->method('handle')->willReturn($fallbackResponse);

        $response = $middleware->process($request, $handler);

        $this->assertSame(200, $response->getStatusCode());
    }
}
