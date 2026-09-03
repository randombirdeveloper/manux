<?php

declare(strict_types=1);

namespace App\Cqrs;

use App\Application\Contracts\EntityStoreInterface;
use App\Core\Container;
use App\Cqrs\Commands\BanUserCommand;
use App\Cqrs\Commands\BanUserHandler;
use App\Cqrs\Commands\LockThreadCommand;
use App\Cqrs\Commands\LockThreadHandler;
use App\Logging\Logger;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\CommandInterface;
use App\Shared\Application\Bus\Middleware\AuditMiddleware;
use App\Shared\Application\Bus\Middleware\MiddlewareInterface;
use App\Shared\Application\Bus\Middleware\TransactionMiddleware;
use App\Shared\Application\Transaction\TransactionManagerInterface;
use App\Shared\Infrastructure\Persistence\DatabaseTransactionManager;
use InvalidArgumentException;
use Throwable;

class CommandBus implements CommandBusInterface
{
    private ?Container $container;
    private ?EntityStoreInterface $em;
    private ?TransactionManagerInterface $transactionManager;
    private ?Logger $logger;
    private array $handlers = [];
    private array $middlewares = [];

    public function __construct(
        ?Container $container = null,
        ?EntityStoreInterface $em = null,
        ?Logger $logger = null,
        ?TransactionManagerInterface $transactionManager = null
    ) {
        $this->container = $container;
        $this->em = $em;
        $this->logger = $logger;
        $this->transactionManager = $transactionManager;

        if ($this->em !== null && $this->transactionManager === null && method_exists($this->em, 'getConnection')) {
            $this->transactionManager = new DatabaseTransactionManager($this->em->getConnection(), $this->em);
        }

        $this->registerDefaultHandlers();
    }

    public function pipe(MiddlewareInterface $middleware): self
    {
        $this->middlewares[] = $middleware;
        return $this;
    }

    public function register(string $commandClass, string|callable|object $handler): void
    {
        $this->handlers[$commandClass] = $handler;
    }

    public function hasHandler(string $commandClass): bool
    {
        return isset($this->handlers[$commandClass]);
    }

    public function dispatch(object $command): mixed
    {
        $commandClass = get_class($command);
        if (!isset($this->handlers[$commandClass])) {
            throw new InvalidArgumentException("No CommandHandler registered for {$commandClass}");
        }

        $coreHandler = function (object $cmd) use ($commandClass): mixed {
            $handler = $this->handlers[$commandClass];

            if (is_callable($handler)) {
                return call_user_func($handler, $cmd);
            }
            if ($handler instanceof CommandHandlerInterface) {
                return $handler->handle($cmd);
            }
            if (is_object($handler) && method_exists($handler, 'handle')) {
                return $handler->handle($cmd);
            }
            if (is_string($handler) && $this->container !== null) {
                $handlerInstance = $this->container->get($handler);
                if ($handlerInstance instanceof CommandHandlerInterface || (is_object($handlerInstance) && method_exists($handlerInstance, 'handle'))) {
                    return $handlerInstance->handle($cmd);
                }
            }

            throw new InvalidArgumentException("Invalid CommandHandler for {$commandClass}");
        };

        if (!empty($this->middlewares)) {
            $pipeline = array_reduce(
                array_reverse($this->middlewares),
                function (callable $next, MiddlewareInterface $middleware): callable {
                    return fn(object $cmd): mixed => $middleware->handle($cmd, $next);
                },
                $coreHandler
            );

            return $pipeline($command);
        }

        $auditMiddleware = new AuditMiddleware($this->em, $this->logger);

        if ($this->transactionManager !== null) {
            $txMiddleware = new TransactionMiddleware($this->transactionManager);
            return $txMiddleware->handle($command, fn($cmd): mixed => $auditMiddleware->handle($cmd, $coreHandler));
        }

        if ($this->em !== null) {
            try {
                return $this->em->transactional(function () use ($command, $auditMiddleware, $coreHandler): mixed {
                    return $auditMiddleware->handle($command, $coreHandler);
                });
            } catch (Throwable $e) {
                $this->em->clear();
                throw $e;
            }
        }

        return $auditMiddleware->handle($command, $coreHandler);
    }

    private function registerDefaultHandlers(): void
    {
        if ($this->em !== null) {
            $this->handlers[LockThreadCommand::class] = new LockThreadHandler($this->em);
            $this->handlers[BanUserCommand::class] = new BanUserHandler($this->em);
        }
    }
}
