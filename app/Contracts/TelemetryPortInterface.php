<?php

declare(strict_types=1);

namespace App\Contracts;

interface TelemetryPortInterface
{
    public function record(TelemetryEventInterface $event): void;

    public function flush(): void;
}
