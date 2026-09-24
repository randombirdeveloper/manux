<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Response;
use App\Logging\Logger;
use Psr\Http\Message\ServerRequestInterface;

final class WebVitalsController extends ApiController
{
    private const VALID_METRICS = ['LCP', 'CLS', 'FID', 'TTFB', 'INP', 'FCP'];
    private ?Logger $logger;

    public function __construct(?Logger $logger = null)
    {
        parent::__construct();
        $this->logger = $logger ?? (function_exists('app') && app()->has(Logger::class) ? app(Logger::class) : null);
    }

    public function collect(ServerRequestInterface $request): Psr7Response
    {
        $raw = (string)$request->getBody();
        $data = json_decode($raw, true);

        if (!is_array($data)) {
            $parsed = $request->getParsedBody();
            $data = is_array($parsed) ? $parsed : [];
        }

        $metric = strtoupper(trim((string)($data['metric'] ?? '')));
        if (!in_array($metric, self::VALID_METRICS, true)) {
            return $this->jsonResponse(['error' => __('seo.telemetry.invalid_payload')], 422);
        }

        $value = isset($data['value']) && is_numeric($data['value']) ? (float)$data['value'] : null;
        if ($value === null) {
            return $this->jsonResponse(['error' => __('seo.telemetry.invalid_payload')], 422);
        }

        $rating = strtolower(trim((string)($data['rating'] ?? 'unknown')));
        $route = (string)($data['route'] ?? '');
        $deviceClass = (string)($data['device_class'] ?? 'desktop');

        if ($this->logger !== null) {
            $this->logger->info((string)__('seo.telemetry.accepted'), [
                'metric' => $metric,
                'value' => $value,
                'rating' => $rating,
                'route' => $route,
                'device_class' => $deviceClass,
            ]);
        }

        return $this->jsonResponse([
            'recorded' => true,
            'metric' => $metric,
            'value' => $value,
            'rating' => $rating,
        ], 200);
    }
}
