<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface ReadinessProbeInterface
{
    public function checks(): array;

    public function detailedChecks(): array;
}

