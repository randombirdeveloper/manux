<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use App\Auth\OAuth\OAuthProvider;
use App\Core\FeatureFlags;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\CategoryApiController;
use App\Http\Controllers\Api\V1\PostApiController;
use Manux\Extension\GraphQLApi\GraphQLController;
use App\Http\Psr7Request;
use App\Metrics\MetricsCollector;
use App\Resilience\CircuitBreaker;
use App\Security\GdprManager;
use Manux\Extension\S3Storage\S3CompatibleDriver;
use App\Tenancy\TenantResolver;
use App\Application\Data\HttpResponse;
use Tests\Fixtures\HttpClientFake;
use App\Application\Contracts\GraphQLExecutorInterface;
use Psr\Http\Message\ServerRequestInterface;

class EnterpriseModulesTest extends TestCase
{
    public function testTenantResolverFromHeaderAndSubdomain(): void
    {
        $resolver = new TenantResolver();

        $request1 = new Psr7Request('GET', 'http://acme.forum.com' . route_path('threads.index'), ['X-Tenant-ID' => 'acme_corp']);
        $this->assertEquals('acme_corp', $resolver->resolve($request1));

        $request2 = new Psr7Request('GET', 'http://tenant1.forum.com' . route_path('threads.index'));
        $this->assertEquals('tenant1', $resolver->resolve($request2));
    }

    public function testCircuitBreakerStateAndFallback(): void
    {
        $breaker = new CircuitBreaker('search_service', 2, 30);

        $result = $breaker->call(fn () => 'success', fn () => 'fallback');
        $this->assertEquals('success', $result);

        try {
            $breaker->call(function () {
                throw new \RuntimeException('API down');
            });
        } catch (\Throwable $e) {
        }

        try {
            $breaker->call(function () {
                throw new \RuntimeException('API down 2');
            });
        } catch (\Throwable $e) {
        }

        $fallbackResult = $breaker->call(fn () => 'should_not_run', fn () => 'circuit_open_fallback');
        $this->assertEquals('circuit_open_fallback', $fallbackResult);
    }

    public function testFeatureFlagsToggle(): void
    {
        FeatureFlags::setFlag('custom_beta_feature', true);
        $this->assertTrue(FeatureFlags::isEnabled('custom_beta_feature'));

        FeatureFlags::setFlag('custom_beta_feature', false);
        $this->assertFalse(FeatureFlags::isEnabled('custom_beta_feature'));
    }

    public function testMetricsCollectorOutput(): void
    {
        MetricsCollector::incrementCounter('http_requests_total', 5);
        MetricsCollector::setGauge('queue_lag_seconds', 1.5);

        $collector = new MetricsCollector();
        $response = $collector->toResponse();
        $body = (string)$response->getBody();

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('http_requests_total 5', $body);
        $this->assertStringContainsString('queue_lag_seconds 1.5', $body);
    }

    public function testGraphQLControllerQueryResolution(): void
    {
        $executor = new class () implements GraphQLExecutorInterface {
            public function execute(string $query, array $variables, ServerRequestInterface $request): array
            {
                return ['threads' => [['id' => 1, 'title' => 'Thread']]];
            }
        };
        $controller = new GraphQLController($executor, true);
        $request = new Psr7Request('POST', route_path('graphql'), [], json_encode([
            'query' => '{ threads { id title } }'
        ]));

        $response = $controller->handle($request);
        $this->assertEquals(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue(isset($data['data']));
        $this->assertTrue(isset($data['data']['threads']));
    }

    public function testOAuthProviderAuthorizationUrl(): void
    {
        $oauth = new OAuthProvider([
            'client_id' => 'test_client',
            'redirect_uri' => 'http://localhost/callback'
        ]);

        $url = $oauth->getAuthorizationUrl('random_state');
        $this->assertStringContainsString('test_client', $url);
        $this->assertStringContainsString('random_state', $url);
    }

    public function testS3CompatibleDriverMockStorage(): void
    {
        $client = new HttpClientFake([
            new HttpResponse(200, ''),
            new HttpResponse(200, 'binary_data'),
            new HttpResponse(204, ''),
        ]);
        $s3 = new S3CompatibleDriver([
            'bucket' => 'test-bucket',
            'endpoint' => 'https://storage.example.test',
            'key' => 'test-access-key',
            'secret' => 'test-secret-key-value-with-32-bytes',
        ], $client);
        $ok = $s3->put('/avatars/test.png', 'binary_data');
        $this->assertTrue($ok);
        $this->assertEquals('binary_data', $s3->get('/avatars/test.png'));
        $this->assertTrue($s3->delete('/avatars/test.png'));
        $this->assertStringStartsWith('Authorization: AWS4-HMAC-SHA256', $client->requests[0]['headers'][0]);
    }
}
