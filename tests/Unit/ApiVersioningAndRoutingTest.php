<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Http\Psr7Request;
use App\Http\Router;

class ApiVersioningAndRoutingTest extends TestCase
{
    public function testApiV2VersioningRouteResolution(): void
    {
        $router = new Router();
        \App\Core\FileLoader::load('routes.api', ['router' => $router]);

        $req = new Psr7Request('GET', route_path('api.v2.get.version'));
        $res = $router->handle($req);

        $this->assertTrue($res->getStatusCode() === 200, 'API v2 version endpoint should return 200 OK');
        $body = json_decode((string)$res->getBody(), true);
        $this->assertTrue($body['version'] === 'v2.0.0-beta', 'API v2 version match');
    }
}
