<?php

declare(strict_types=1);

namespace App\Cqrs;

use App\Core\Container;
use App\Database\EntityManager;
use App\Domain\Entities\AuditLog;

class CommandBus
{
    private Container $container;
    private EntityManager $em;
    /** @var array<string, string|callable|object> */
    private array $handlers = [];

    public function __construct(?Container $container = null, ?EntityManager $em = null)
    {
        $this->container = $container ?? Container::getInstance();
        $this->em = $em ?? new EntityManager();
    }

    public function register(string $commandClass, string|callable|object $handler): void
    {
        $this->handlers[$commandClass] = $handler;
    }

    public function dispatch(object $command): mixed
    {
        $commandClass = get_class($command);
        if (!isset($this->handlers[$commandClass])) {
            // Auto-resolve convention: CreateThreadCommand -> CreateThreadHandler
            $handlerClass = str_replace('Command', 'Handler', $commandClass);
            if (class_exists($handlerClass)) {
                $this->handlers[$commandClass] = $handlerClass;
            } else {
                throw new \InvalidArgumentException("No CommandHandler registered for {$commandClass}");
            }
        }

        $handler = $this->handlers[$commandClass];

        // Audit Log Middleware
        $this->recordAuditLog($command);

        // Transaction Middleware wrapping command execution
        $connection = $this->em->getConnection();
        $inTx = $connection->inTransaction();

        if (!$inTx) {
            $connection->beginTransaction();
        }

        try {
            if (is_callable($handler)) {
                $result = call_user_func($handler, $command);
            } elseif ($handler instanceof CommandHandlerInterface) {
                $result = $handler->handle($command);
            } else {
                /** @var CommandHandlerInterface $handlerInstance */
                $handlerInstance = $this->container->get($handler);
                $result = $handlerInstance->handle($command);
            }

            $this->em->flush();

            if (!$inTx) {
                $connection->commit();
            }

            return $result;
        } catch (\Throwable $e) {
            if (!$inTx && $connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $e;
        }
    }

    private function recordAuditLog(object $command): void
    {
        try {
            $audit = new AuditLog();
            $audit->user_id = property_exists($command, 'user_id') ? (int)$command->user_id : null;
            $audit->action = str_replace(['App\\Cqrs\\Commands\\', 'Command'], '', get_class($command));
            $audit->entity_type = 'Command';
            $audit->entity_id = '0';
            $audit->changes_json = json_encode(get_object_vars($command), JSON_UNESCAPED_UNICODE);
            $audit->ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

            $this->em->persist($audit);
        } catch (\Throwable $e) {
            // Audit log failure should not break critical flow
        }
    }
}
