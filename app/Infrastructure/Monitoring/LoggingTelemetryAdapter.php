<?php

declare(strict_types=1);

namespace App\Infrastructure\Monitoring;

use App\Contracts\TelemetryEventInterface;
use App\Contracts\TelemetryPortInterface;
use App\Logging\Logger;
use Psr\Log\LoggerInterface;

final class LoggingTelemetryAdapter implements TelemetryPortInterface
{
    private LoggerInterface $logger;
    private array $buffer = [];

    public function __construct(?LoggerInterface $logger = null)
    {
        $this->logger = $logger ?? (function_exists('app') && app()->has(Logger::class) ? app(Logger::class) : new Logger());
    }

    public function record(TelemetryEventInterface $event): void
    {
        $this->buffer[] = $event;
        $messageKey = function_exists('__') ? (string)__('monitoring.telemetry_event') : 'telemetry_event';
        $this->logger->info($messageKey, [
            'event' => $event->getEventName(),
            'tenant_id' => $event->getTenantId(),
            'timestamp' => $event->getTimestamp(),
            'payload' => $event->getPayload(),
        ]);
    }

    public function flush(): void
    {
        $this->buffer = [];
    }

    public function getBufferedCount(): int
    {
        return count($this->buffer);
    }
}
