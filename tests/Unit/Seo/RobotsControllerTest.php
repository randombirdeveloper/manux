<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Http\Psr7Request;
use App\Seo\RobotsController;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class RobotsControllerTest extends TestCase
{
    public function testIndexReturnsRobotsTxtResponse(): void
    {
        $controller = new RobotsController();
        $request = new Psr7Request('GET', route_path('seo.robots'));

        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('text/plain', $response->getHeaderLine('Content-Type'));

        $body = (string)$response->getBody();
        $this->assertStringContainsString('User-agent: *', $body);
        $this->assertStringContainsString('Disallow: /api/', $body);
        $this->assertStringContainsString('Disallow: /auth/', $body);
        $this->assertStringContainsString('Disallow: /notifications/', $body);
        $this->assertStringContainsString('Sitemap:', $body);
    }
}
