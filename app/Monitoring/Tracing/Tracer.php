<?php

declare(strict_types=1);

namespace App\Monitoring\Tracing;

use App\Core\Monitoring\TraceContext;

final class Tracer
{
    private static ?Tracer $instance = null;
    private array $activeSpans = [];
    private array $completedSpans = [];
    private float $sampleRate;

    public function __construct(float $sampleRate = 1.0)
    {
        $this->sampleRate = max(0.0, min(1.0, $sampleRate));
    }

    public static function getInstance(): Tracer
    {
        if (self::$instance === null) {
            self::$instance = new Tracer();
        }
        return self::$instance;
    }

    public static function setInstance(?Tracer $tracer): void
    {
        self::$instance = $tracer;
    }

    public function shouldSample(): bool
    {
        if ($this->sampleRate >= 1.0) {
            return true;
        }
        if ($this->sampleRate <= 0.0) {
            return false;
        }
        return (mt_rand(1, 10000) / 10000) <= $this->sampleRate;
    }

    public function startSpan(
        string $name,
        array $attributes = [],
        ?string $parentSpanId = null,
        string $kind = 'INTERNAL'
    ): Span {
        $traceId = TraceContext::getTraceId();
        $spanId = bin2hex(random_bytes(8));
        $effectiveParentId = $parentSpanId ?? ($this->getActiveSpan()?->getSpanId());

        return new Span(
            $name,
            $traceId,
            $spanId,
            $effectiveParentId,
            $kind,
            null,
            $attributes
        );
    }

    public function startActiveSpan(
        string $name,
        array $attributes = [],
        string $kind = 'INTERNAL'
    ): Span {
        $span = $this->startSpan($name, $attributes, null, $kind);
        $this->activeSpans[] = $span;
        return $span;
    }

    public function getActiveSpan(): ?Span
    {
        if (empty($this->activeSpans)) {
            return null;
        }
        return end($this->activeSpans) ?: null;
    }

    public function endSpan(Span $span, ?string $status = null, ?string $description = null): void
    {
        if ($status !== null) {
            $span->setStatus($status, $description);
        }
        $span->end();

        $key = array_search($span, $this->activeSpans, true);
        if (is_int($key)) {
            array_splice($this->activeSpans, $key, 1);
        }

        $this->completedSpans[] = $span;
    }

    public function getCompletedSpans(): array
    {
        return $this->completedSpans;
    }

    public function clear(): void
    {
        $this->activeSpans = [];
        $this->completedSpans = [];
    }

    public function extractTraceparent(string $header): ?array
    {
        $header = trim($header);
        if (!preg_match('/^([0-9a-f]{2})-([0-9a-f]{32})-([0-9a-f]{16})-([0-9a-f]{2})$/i', $header, $matches)) {
            return null;
        }

        return [
            'version' => $matches[1],
            'trace_id' => $matches[2],
            'parent_span_id' => $matches[3],
            'flags' => $matches[4],
        ];
    }

    public function injectTraceparent(?Span $span = null): string
    {
        $targetSpan = $span ?? $this->getActiveSpan();
        $traceId = $targetSpan ? $targetSpan->getTraceId() : TraceContext::getTraceId();
        $spanId = $targetSpan ? $targetSpan->getSpanId() : bin2hex(random_bytes(8));

        return sprintf('00-%s-%s-01', $traceId, $spanId);
    }
}
