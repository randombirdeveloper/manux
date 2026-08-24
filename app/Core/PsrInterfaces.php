<?php

declare(strict_types=1);

namespace Psr\EventDispatcher;

if (!interface_exists(EventDispatcherInterface::class)) {
    interface EventDispatcherInterface
    {
        public function dispatch(object $event): object;
    }
}

if (!interface_exists(StoppableEventInterface::class)) {
    interface StoppableEventInterface
    {
        public function isPropagationStopped(): bool;
    }
}

namespace Psr\Http\Server;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

if (!interface_exists(RequestHandlerInterface::class)) {
    interface RequestHandlerInterface
    {
        public function handle(ServerRequestInterface $request): ResponseInterface;
    }
}

if (!interface_exists(MiddlewareInterface::class)) {
    interface MiddlewareInterface
    {
        public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface;
    }
}

namespace Psr\Log;

if (!interface_exists(LoggerInterface::class)) {
    interface LoggerInterface
    {
        public function emergency(\Stringable|string $message, array $context = []): void;
        public function alert(\Stringable|string $message, array $context = []): void;
        public function critical(\Stringable|string $message, array $context = []): void;
        public function error(\Stringable|string $message, array $context = []): void;
        public function warning(\Stringable|string $message, array $context = []): void;
        public function notice(\Stringable|string $message, array $context = []): void;
        public function info(\Stringable|string $message, array $context = []): void;
        public function debug(\Stringable|string $message, array $context = []): void;
        public function log($level, \Stringable|string $message, array $context = []): void;
    }
}

if (!class_exists(AbstractLogger::class)) {
    abstract class AbstractLogger implements LoggerInterface
    {
        public function emergency(\Stringable|string $message, array $context = []): void { $this->log('emergency', $message, $context); }
        public function alert(\Stringable|string $message, array $context = []): void { $this->log('alert', $message, $context); }
        public function critical(\Stringable|string $message, array $context = []): void { $this->log('critical', $message, $context); }
        public function error(\Stringable|string $message, array $context = []): void { $this->log('error', $message, $context); }
        public function warning(\Stringable|string $message, array $context = []): void { $this->log('warning', $message, $context); }
        public function notice(\Stringable|string $message, array $context = []): void { $this->log('notice', $message, $context); }
        public function info(\Stringable|string $message, array $context = []): void { $this->log('info', $message, $context); }
        public function debug(\Stringable|string $message, array $context = []): void { $this->log('debug', $message, $context); }
    }
}

