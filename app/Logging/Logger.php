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

    public function log($level, \Stringable|string $message, array $context = []): void
    {
        $msg = (string)$message;
        foreach ($this->handlers as $handler) {
            $handler->handle((string)$level, $msg, $context);
        }
    }
}
