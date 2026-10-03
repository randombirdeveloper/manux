<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Config;
use App\Http\Psr7Response;
use App\Metrics\MetricsCollector;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class MetricsController
{
    private readonly MetricsCollector $metricsCollector;

    public function __construct(?MetricsCollector $metricsCollector = null)
    {
        $this->metricsCollector = $metricsCollector instanceof MetricsCollector
            ? $metricsCollector
            : new MetricsCollector();
    }

    public function index(?ServerRequestInterface $request = null): ResponseInterface
    {
        $requiredToken = (string)Config::get('telemetry.metrics_auth_token', '');
        if ($requiredToken !== '' && $request !== null) {
            $authHeader = $request->getHeaderLine('Authorization');
            $expectedBearer = 'Bearer ' . $requiredToken;
            $queryToken = $request->getQueryParams()['token'] ?? null;

            if ($authHeader !== $expectedBearer && $queryToken !== $requiredToken) {
                return new Psr7Response(401, ['Content-Type' => 'text/plain'], 'Unauthorized');
            }
        }

        return $this->metricsCollector->toResponse();
    }
}
