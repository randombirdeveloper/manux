<?php

declare(strict_types=1);

namespace App\Monitoring\Telemetry;

final class InMemoryTelemetryStore implements TelemetryStoreInterface
{
    private array $counters = [];
    private array $gauges = [];
    private array $histograms = [];
    private int $maxHistogramSamples;

    public function __construct(int $maxHistogramSamples = 10000)
    {
        $this->maxHistogramSamples = $maxHistogramSamples;
    }

    public function increment(string $metric, int $amount = 1, array $labels = []): void
    {
        $key = $this->formatMetricKey($metric, $labels);
        $this->counters[$key] = ($this->counters[$key] ?? 0) + $amount;
    }

    public function gauge(string $metric, float|int $value, array $labels = []): void
    {
        $key = $this->formatMetricKey($metric, $labels);
        $this->gauges[$key] = $value;
    }

    public function observe(string $metric, float $value, array $labels = []): void
    {
        $key = $this->formatMetricKey($metric, $labels);
        if (!isset($this->histograms[$key])) {
            $this->histograms[$key] = [];
        }

        if (count($this->histograms[$key]) >= $this->maxHistogramSamples) {
            array_shift($this->histograms[$key]);
        }

        $this->histograms[$key][] = $value;
    }

    public function getCounters(): array
    {
        return $this->counters;
    }

    public function getGauges(): array
    {
        return $this->gauges;
    }

    public function getHistograms(): array
    {
        return $this->histograms;
    }

    public function reset(): void
    {
        $this->counters = [];
        $this->gauges = [];
        $this->histograms = [];
    }

    private function formatMetricKey(string $name, array $labels = []): string
    {
        if (empty($labels)) {
            return $name;
        }

        $formatted = [];
        foreach ($labels as $k => $v) {
            $safeVal = str_replace(['\\', '"'], ['\\\\', '\"'], (string)$v);
            $formatted[] = "{$k}=\"{$safeVal}\"";
        }

        return $name . '{' . implode(',', $formatted) . '}';
    }
}
