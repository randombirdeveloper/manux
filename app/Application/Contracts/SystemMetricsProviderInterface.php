<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface SystemMetricsProviderInterface
{
    public function getMetrics(): array;
}
