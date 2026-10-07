<?php

declare(strict_types=1);

namespace App\Cqrs;

use App\Core\Container;
use App\Cqrs\Commands\BanUserCommand;
use App\Cqrs\Commands\BanUserHandler;
use App\Cqrs\Commands\LockThreadCommand;
use App\Cqrs\Commands\LockThreadHandler;
use App\Logging\Logger;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\Operations\Domain\Repository\AuditLogRepositoryInterface;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\CommandInterface;
use App\Shared\Application\Bus\Middleware\AuditMiddleware;
use App\Shared\Application\Bus\Middleware\MiddlewareInterface;
use App\Shared\Application\Bus\Middleware\TransactionMiddleware;
use App\Shared\Application\Transaction\TransactionManagerInterface;
use InvalidArgumentException;
use Throwable;

class CommandBus implements CommandBusInterface
{
    private ?Container $container;
    private ?AuditLogRepositoryInterface $auditLogs;
    private ?TransactionManagerInterface $transactionManager;
    private ?Logger $logger;
    private array $handlers = [];
    private array $middlewares = [];

    public function __construct(
        ?Container $container = null,
        mixed $auditLogsOrStorage = null,
        ?Logger $logger = null,
        ?TransactionManagerInterface $transactionManager = null
    ) {
        $this->container = $container;
        $this->logger = $logger;
        $this->transactionManager = $transactionManager;

        if ($auditLogsOrStorage instanceof AuditLogRepositoryInterface) {
            $this->auditLogs = $auditLogsOrStorage;
        } elseif (function_exists('app') && app()->has(AuditLogRepositoryInterface::class)) {
            $this->auditLogs = app(AuditLogRepositoryInterface::class);
        } else {
            $this->auditLogs = null;
        }

        if ($this->transactionManager === null && function_exists('app') && app()->has(TransactionManagerInterface::class)) {
            $this->transactionManager = app(TransactionManagerInterface::class);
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

    public function dispatch(CommandInterface $command): mixed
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
            if (is_string($handler)) {
                $handlerInstance = ($this->container !== null && $this->container->has($handler))
                    ? $this->container->get($handler)
                    : (class_exists($handler) ? new $handler() : null);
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
                    return fn (object $cmd): mixed => $middleware->handle($cmd, $next);
                },
                $coreHandler
            );

            return $pipeline($command);
        }

        $auditMiddleware = new AuditMiddleware($this->auditLogs, $this->logger);

        if ($this->transactionManager !== null) {
            $txMiddleware = new TransactionMiddleware($this->transactionManager);
            return $txMiddleware->handle($command, fn ($cmd): mixed => $auditMiddleware->handle($cmd, $coreHandler));
        }

        return $auditMiddleware->handle($command, $coreHandler);
    }

    private function registerDefaultHandlers(): void
    {
        $threads = function_exists('app') && app()->has(ThreadRepositoryInterface::class)
            ? app(ThreadRepositoryInterface::class)
            : null;
        $users = function_exists('app') && app()->has(UserRepositoryInterface::class)
            ? app(UserRepositoryInterface::class)
            : null;

        if ($threads !== null) {
            $this->handlers[LockThreadCommand::class] = new LockThreadHandler($threads);
        }
        if ($users !== null) {
            $this->handlers[BanUserCommand::class] = new BanUserHandler($users);
        }
    }
}
