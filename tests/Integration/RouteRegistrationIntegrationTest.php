<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

class RouteRegistrationIntegrationTest extends TestCase
{
    public function testWebAndApiRoutesLoadedAndResolvable(): void
    {
        $app = require __DIR__ . '/../../bootstrap/app.php';

        $level = ob_get_level();
        try {
            $requestRoot = new Psr7Request('GET', '/');
            $responseRoot = $app->handle($requestRoot);
            $this->assertSame(200, $responseRoot->getStatusCode(), 'Root URI should return 200 OK');
            $this->assertStringContainsString('Manux', (string)$responseRoot->getBody(), 'Root response body match');

            $requestApi = new Psr7Request('GET', '/api/v1/categories');
            $responseApi = $app->handle($requestApi);
            $this->assertSame(200, $responseApi->getStatusCode(), 'Categories API should return 200 OK');

            $requestHealth = new Psr7Request('GET', '/healthz');
            $responseHealth = $app->handle($requestHealth);
            $this->assertSame(200, $responseHealth->getStatusCode(), 'Healthz route should return 200 OK');
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }
}
