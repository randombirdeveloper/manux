<?php

declare(strict_types=1);

namespace Tests\Integration;


use PHPUnit\Framework\TestCase;
use App\Http\Psr7Request;

class RouteRegistrationIntegrationTest extends TestCase
{
    public function testWebAndApiRoutesLoadedAndResolvable(): void
    {
        /** @var \App\Core\App $app */
        $app = require __DIR__ . '/../../bootstrap/app.php';

        // 1. Test Root Route
        $requestRoot = new Psr7Request('GET', '/');
        $responseRoot = $app->handle($requestRoot);
        assert($responseRoot->getStatusCode() === 200, 'Root URI should return 200 OK');
        assert(str_contains((string)$responseRoot->getBody(), '3.0.0-enterprise'), 'Root response body match');

        // 2. Test API Category Route
        $requestApi = new Psr7Request('GET', '/api/v1/categories');
        $responseApi = $app->handle($requestApi);
        assert($responseApi->getStatusCode() === 200, 'Categories API should return 200 OK');

        // 3. Test Health Route
        $requestHealth = new Psr7Request('GET', '/healthz');
        $responseHealth = $app->handle($requestHealth);
        assert($responseHealth->getStatusCode() === 200, 'Healthz route should return 200 OK');
    }
}
