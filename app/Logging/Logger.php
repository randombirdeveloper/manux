<?php

declare(strict_types=1);

namespace App\Logging;

use App\Logging\handlers\HandlerInterface;
use App\Logging\handlers\JsonStreamHandler;
use App\Logging\handlers\StreamHandler;
use Psr\Log\AbstractLogger;

class Logger extends AbstractLogger
{
    private array $handlers = [];
    private array $globalContext = [];

    public function __construct(array $handlers = [])
    {
        if (empty($handlers)) {
            $this->handlers[] = new StreamHandler();
        } else {
            $this->handlers = $handlers;
        }
    }

    public static function createJson(string $stream = 'storage/logs/app.json', string $minLevel = 'debug', bool $rotateDaily = false): self
    {
        return new self([new JsonStreamHandler($stream, $minLevel, $rotateDaily)]);
    }

    public function addHandler(HandlerInterface $handler): void
    {
        $this->handlers[] = $handler;
    }

    public function getHandlers(): array
    {
        return $this->handlers;
    }

    public function withContext(array $context): self
    {
        $new = clone $this;
        $new->globalContext = array_merge($this->globalContext, $context);
        return $new;
    }

    public function setCorrelationId(string $requestId): void
    {
        $this->globalContext['request_id'] = $requestId;
    }

    public function setTraceId(string $traceId): void
    {
        $this->globalContext['trace_id'] = $traceId;
    }

    public function log($level, \Stringable|string $message, array $context = []): void
    {
        $msg = (string)$message;
        $mergedContext = array_merge($this->globalContext, $context);
        foreach ($this->handlers as $handler) {
            $handler->handle((string)$level, $msg, $mergedContext);
        }
    }
}
