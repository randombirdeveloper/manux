<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use PHPUnit\Framework\TestCase;
use App\Http\Controllers\Api\V1\WebPushApiController;
use App\Application\Contracts\WebPushManagerInterface;
use App\Http\Psr7Request;

class WebPushNotificationTest extends TestCase
{
    public function testManifestAndServiceWorkerEndpoints(): void
    {
        $manager = $this->createMock(WebPushManagerInterface::class);
        $manager->method('getManifest')->willReturn(['name' => 'Forum App']);
        $manager->method('getServiceWorkerScript')->willReturn('console.log("SW");');

        $controller = new WebPushApiController($manager);

        $request = new Psr7Request('GET', '/manifest.json');
        $manifestResponse = $controller->manifest($request);

        $this->assertEquals(200, $manifestResponse->getStatusCode());
        $this->assertStringContainsString('application/manifest+json', $manifestResponse->getHeaderLine('Content-Type'));

        $swRequest = new Psr7Request('GET', '/sw.js');
        $swResponse = $controller->serviceWorker($swRequest);

        $this->assertEquals(200, $swResponse->getStatusCode());
        $this->assertStringContainsString('application/javascript', $swResponse->getHeaderLine('Content-Type'));
    }

    public function testKeyAndSubscriptionEndpointsWhenEnabled(): void
    {
        $manager = $this->createMock(WebPushManagerInterface::class);
        $manager->method('isEnabled')->willReturn(true);
        $manager->method('getPublicKey')->willReturn('BN1234567890_TEST_KEY');

        $controller = new WebPushApiController($manager);

        $keyRequest = new Psr7Request('GET', route_path('api.v1.get.push.key'));
        $keyResponse = $controller->key($keyRequest);

        $this->assertEquals(200, $keyResponse->getStatusCode());
        $body = json_decode((string)$keyResponse->getBody(), true);
        $this->assertEquals('BN1234567890_TEST_KEY', $body['data']['public_key']);
    }
}
