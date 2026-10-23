<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Domain\Enums\ApiEnvelopeStatus;
use App\Domain\Enums\ApiVersion;
use App\Http\Controllers\Api\HealthCheckController;
use App\Http\Controllers\Api\V3\V3ForumBootstrapApiController;
use App\Http\Controllers\Api\V3\V3ThreadApiController;
use App\Http\Middlewares\ApiVersionMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Logging\handlers\JsonStreamHandler;
use App\Storage\ImageProcessor;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class Phase3FeaturesTest extends TestCase
{
    public function testApiVersionMiddlewareAddsDeprecationHeadersToV1(): void
    {
        $middleware = new ApiVersionMiddleware();
        $request = new Psr7Request('GET', route_path('api.v1.post.threads'));
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame(ApiVersion::V1->value, $response->getHeaderLine('X-API-Version'));
        self::assertTrue($response->hasHeader('Deprecation'));
        self::assertTrue($response->hasHeader('Sunset'));
        self::assertStringContainsString('successor-version', $response->getHeaderLine('Link'));
    }

    public function testApiVersionMiddlewareSetsV3Header(): void
    {
        $middleware = new ApiVersionMiddleware();
        $request = new Psr7Request('GET', route_path('api.v3.get.threads'));
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame(ApiVersion::V3->value, $response->getHeaderLine('X-API-Version'));
        self::assertFalse($response->hasHeader('Deprecation'));
    }

    public function testV3ThreadApiControllerReturnsEnvelopeData(): void
    {
        $controller = new V3ThreadApiController();
        $request = new Psr7Request('GET', route_path('api.v3.get.threads'));
        $response = $controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $json = json_decode($body, true);

        self::assertIsArray($json);
        $data = $json['data'] ?? $json;
        self::assertSame(ApiVersion::V3->value, $data['api_version']);
        self::assertSame(ApiEnvelopeStatus::SUCCESS->value, $data['status']);
        self::assertArrayHasKey('pagination', $data['meta']);
        self::assertArrayHasKey('links', $data);
    }

    public function testV3ForumBootstrapApiControllerReturnsThemeAndCategoriesEnvelope(): void
    {
        $controller = new V3ForumBootstrapApiController();
        $request = new Psr7Request('GET', route_path('api.v3.get.bootstrap'));
        $response = $controller->bootstrap($request);

        self::assertSame(200, $response->getStatusCode());
        $json = json_decode((string)$response->getBody(), true);
        self::assertIsArray($json);
        $envelope = $json['data'] ?? $json;
        self::assertSame(ApiVersion::V3->value, $envelope['api_version']);
        self::assertSame(ApiEnvelopeStatus::SUCCESS->value, $envelope['status']);
        self::assertArrayHasKey('theme', $envelope['data']);
        self::assertArrayHasKey('tokens', $envelope['data']['theme']);
        self::assertArrayHasKey('presets', $envelope['data']['theme']);
        self::assertArrayHasKey('categories', $envelope['data']);
        self::assertArrayHasKey('links', $envelope);
    }

    public function testHealthCheckControllerHealthEndpoint(): void
    {
        $controller = new HealthCheckController();
        $request = new Psr7Request('GET', route_path('api.v1.health'));
        $response = $controller->health($request);

        self::assertTrue(in_array($response->getStatusCode(), [200, 503], true));
        $json = json_decode((string)$response->getBody(), true);
        self::assertIsArray($json);
        $data = $json['data'] ?? $json;
        self::assertArrayHasKey('services', $data);
    }

    public function testJsonStreamHandlerWritesValidJsonLine(): void
    {
        $logFile = sys_get_temp_dir() . '/test_json_log_' . bin2hex(random_bytes(4)) . '.json';
        $handler = new JsonStreamHandler($logFile);

        $handler->handle('info', 'System status OK', ['request_id' => 'req-12345', 'user_id' => 42]);

        self::assertFileExists($logFile);
        $content = file_get_contents($logFile);
        self::assertNotEmpty($content);

        $data = json_decode(trim((string)$content), true);
        self::assertIsArray($data);
        self::assertSame('INFO', $data['level']);
        self::assertSame('System status OK', $data['message']);
        self::assertSame('req-12345', $data['correlation_id']);
        self::assertSame(42, $data['context']['user_id']);

        @unlink($logFile);
    }

    public function testImageProcessorCdnUrlRewriter(): void
    {
        $url1 = ImageProcessor::getCdnUrl('uploads/avatar.png', 'https://cdn.example.com');
        self::assertSame('https://cdn.example.com/uploads/avatar.png', $url1);

        $url2 = ImageProcessor::getCdnUrl('/uploads/avatar.png', '');
        self::assertSame('/uploads/avatar.png', $url2);

        $signedUrl = ImageProcessor::generateSignedUrl('uploads/avatar.png', 300, 'secret-key-123');
        self::assertStringContainsString('expires=', $signedUrl);
        self::assertStringContainsString('signature=', $signedUrl);

        parse_str((string)parse_url($signedUrl, PHP_URL_QUERY), $query);
        $isValid = ImageProcessor::verifySignedUrl('uploads/avatar.png', (int)$query['expires'], (string)$query['signature'], 'secret-key-123');
        self::assertTrue($isValid);

        $isInvalid = ImageProcessor::verifySignedUrl('uploads/avatar.png', (int)$query['expires'], 'invalid-signature', 'secret-key-123');
        self::assertFalse($isInvalid);
    }
}
