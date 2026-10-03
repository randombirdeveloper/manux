<?php

declare(strict_types=1);

namespace App\Monitoring\Telemetry;

interface TelemetryStoreInterface
{
    public function increment(string $metric, int $amount = 1, array $labels = []): void;

    public function gauge(string $metric, float|int $value, array $labels = []): void;

    public function observe(string $metric, float $value, array $labels = []): void;

    public function getCounters(): array;

    public function getGauges(): array;

    public function getHistograms(): array;

    public function reset(): void;
}
