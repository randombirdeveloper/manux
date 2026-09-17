<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

class RouteRegistrationIntegrationTest extends TestCase
{
    public function testWebAndApiRoutesLoadedAndResolvable(): void
    {
        $app = \App\Core\FileLoader::load('bootstrap.app');

        $level = ob_get_level();
        try {
            $requestRoot = new Psr7Request('GET', '/');
            $responseRoot = $app->handle($requestRoot);
            $this->assertSame(200, $responseRoot->getStatusCode(), (string)$responseRoot->getBody());
            $this->assertStringContainsString('Manux', (string)$responseRoot->getBody(), 'Root response body match');

            $requestApi = new Psr7Request('GET', route_path('api.v1.post.categories'));
            $responseApi = $app->handle($requestApi);
            $this->assertSame(200, $responseApi->getStatusCode(), 'Categories API should return 200 OK');

            $requestHealth = new Psr7Request('GET', route_path('healthz'));
            $responseHealth = $app->handle($requestHealth);
            $this->assertSame(200, $responseHealth->getStatusCode(), 'Healthz route should return 200 OK');
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }
}
