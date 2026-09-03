<?php

declare(strict_types=1);

namespace App\Cqrs;

use App\Core\Container;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\AuditLog;
use App\Logging\Logger;
use InvalidArgumentException;
use Throwable;

class CommandBus
{
    private Container $container;
    private EntityStoreInterface $em;
    private Logger $logger;
    private array $handlers = [];

    public function __construct(?Container $container = null, ?EntityStoreInterface $em = null, ?Logger $logger = null)
    {
        $this->container = $container ?? Container::getInstance();
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->logger = $logger ?? new Logger();
    }

    public function register(string $commandClass, string|callable|object $handler): void
    {
        $this->handlers[$commandClass] = $handler;
    }

    public function dispatch(object $command): mixed
    {
        $commandClass = get_class($command);
        if (!isset($this->handlers[$commandClass])) {
            $handlerClass = (string)preg_replace('/Command$/', 'Handler', $commandClass);
            if (!class_exists($handlerClass)) {
                $handlerClass = str_replace('Command', 'Handler', $commandClass);
            }

            if (class_exists($handlerClass)) {
                $this->handlers[$commandClass] = $handlerClass;
            } else {
                throw new InvalidArgumentException("No CommandHandler registered for {$commandClass}");
            }
        }

        $handler = $this->handlers[$commandClass];

        $this->recordAuditLog($command);

        return $this->em->transactional(function () use ($handler, $command): mixed {
            if (is_callable($handler)) {
                $result = call_user_func($handler, $command);
            } elseif ($handler instanceof CommandHandlerInterface) {
                $result = $handler->handle($command);
            } else {
                $handlerInstance = $this->container->get($handler);
                $result = $handlerInstance->handle($command);
            }

            return $result;
        });
    }

    private function recordAuditLog(object $command): void
    {
        try {
            $audit = new AuditLog();
            $audit->user_id = property_exists($command, 'user_id') ? (int)$command->user_id : null;
            $audit->action = str_replace(['App\\Cqrs\\Commands\\', 'Command'], '', get_class($command));
            $audit->entity_type = 'Command';
            $audit->entity_id = '0';
            $audit->changes_json = (string)json_encode(get_object_vars($command), JSON_UNESCAPED_UNICODE);
            $audit->ip_address = property_exists($command, 'ip_address') && is_string($command->ip_address) ? $command->ip_address : '127.0.0.1';

            $this->em->persist($audit);
        } catch (Throwable $e) {
            $this->logger->warning($e->getMessage(), ['command' => get_class($command)]);
        }
    }
}
