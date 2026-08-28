<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Psr7Response;
use App\Metrics\MetricsCollector;

final class MetricsController
{
    public function __construct(private readonly MetricsCollector $metricsCollector)
    {
    }

    public function index(): Psr7Response
    {
        return $this->metricsCollector->toResponse();
    }
}
