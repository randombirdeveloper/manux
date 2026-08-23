<?php

declare(strict_types=1);

namespace App\Logging;

use App\Logging\handlers\HandlerInterface;
use App\Logging\handlers\StreamHandler;
use Psr\Log\AbstractLogger;
use Psr\Log\InvalidArgumentException;

class Logger extends AbstractLogger
{
    /** @var HandlerInterface[] */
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

    public function addHandler(HandlerInterface $handler): void
    {
        $this->handlers[] = $handler;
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

    public function log($level, \Stringable|string $message, array $context = []): void
    {
        $msg = (string)$message;
        $mergedContext = array_merge($this->globalContext, $context);
        foreach ($this->handlers as $handler) {
            $handler->handle((string)$level, $msg, $mergedContext);
        }
    }
}

