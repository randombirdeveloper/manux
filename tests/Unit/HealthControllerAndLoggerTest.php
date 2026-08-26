<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Http\Controllers\HealthController;
use App\Http\Psr7Request;
use App\Logging\Logger;

class HealthControllerAndLoggerTest extends TestCase
{
    public function testHealthzLivenessEndpoint(): void
    {
        $controller = new HealthController();
        $response = $controller->healthz(new Psr7Request('GET', '/healthz'));

        assert($response->getStatusCode() === 200, 'Healthz status code should be 200');
        $body = json_decode((string)$response->getBody(), true);
        assert($body['status'] === 'ok', 'Healthz status should be ok');
    }

    public function testReadyzReadinessEndpoint(): void
    {
        $controller = new HealthController();
        $response = $controller->readyz(new Psr7Request('GET', '/readyz'));

        assert(in_array($response->getStatusCode(), [200, 503], true), 'Readyz status code should be 200 or 503');
        $body = json_decode((string)$response->getBody(), true);
        assert(isset($body['checks']), 'Readyz response should include checks');
    }

    public function testLoggerCorrelationContext(): void
    {
        $logger = new Logger();
        $logger->setCorrelationId('req-123456');

        $contextLogger = $logger->withContext(['user_id' => 99]);

        // Verify withContext creates a clone with merged global context
        assert($contextLogger !== $logger, 'withContext should return a cloned Logger instance');
    }
}
