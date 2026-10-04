<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface HealthCheckContributorInterface
{
    public function healthChecks(): array;
}
