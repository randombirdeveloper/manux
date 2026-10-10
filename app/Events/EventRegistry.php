<?php

declare(strict_types=1);

namespace App\Events;

use ReflectionClass;
use ReflectionProperty;

final class EventRegistry
{
    private static ?self $instance = null;
    private array $typeToClass = [];
    private array $classToType = [];
    private array $legacyAliases = [];

    public function __construct()
    {
        $this->registerDefaults();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function setInstance(?self $instance): void
    {
        self::$instance = $instance;
    }

    public function register(string $eventType, string $eventClass, array $legacyAliases = []): void
    {
        $this->typeToClass[$eventType] = $eventClass;
        $this->classToType[$eventClass] = $eventType;

        foreach ($legacyAliases as $alias) {
            $this->legacyAliases[$alias] = $eventType;
        }
    }

    public function resolveClass(string $eventType): ?string
    {
        if (isset($this->typeToClass[$eventType])) {
            return $this->typeToClass[$eventType];
        }

        if (isset($this->legacyAliases[$eventType])) {
            $normalized = $this->legacyAliases[$eventType];
            return $this->typeToClass[$normalized] ?? null;
        }

        if (class_exists($eventType)) {
            return $eventType;
        }

        return null;
    }

    public function resolveEventType(object|string $event): string
    {
        $className = is_object($event) ? get_class($event) : $event;

        if (isset($this->classToType[$className])) {
            return $this->classToType[$className];
        }

        if (isset($this->legacyAliases[$className])) {
            return $this->legacyAliases[$className];
        }

        if (isset($this->typeToClass[$className])) {
            return $className;
        }

        return $className;
    }

    public function createEventInstance(EventEnvelope $envelope): ?object
    {
        $eventClass = $this->resolveClass($envelope->eventType);
        if ($eventClass === null || !class_exists($eventClass)) {
            return null;
        }

        $reflection = new ReflectionClass($eventClass);
        $instance = $reflection->newInstanceWithoutConstructor();

        foreach ($envelope->payload as $key => $value) {
            if ($reflection->hasProperty((string)$key)) {
                $property = $reflection->getProperty((string)$key);
                $property->setValue($instance, $value);
            } elseif (property_exists($instance, (string)$key)) {
                $instance->{(string)$key} = $value;
            }
        }

        return $instance;
    }

    public function toEnvelope(
        object $event,
        string $tenantKey = 'default',
        ?string $correlationId = null,
        ?string $causationId = null
    ): EventEnvelope {
        $eventType = $this->resolveEventType($event);
        $payload = [];

        $reflection = new ReflectionClass($event);
        foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $prop) {
            $payload[$prop->getName()] = $prop->getValue($event);
        }

        $aggregateType = null;
        $aggregateId = null;

        if (isset($payload['thread_id'])) {
            $aggregateType = 'thread';
            $aggregateId = (string)$payload['thread_id'];
        } elseif (isset($payload['post_id'])) {
            $aggregateType = 'post';
            $aggregateId = (string)$payload['post_id'];
        } elseif (isset($payload['user_id'])) {
            $aggregateType = 'user';
            $aggregateId = (string)$payload['user_id'];
        } elseif (isset($payload['category_id'])) {
            $aggregateType = 'category';
            $aggregateId = (string)$payload['category_id'];
        }

        return new EventEnvelope(
            $eventType,
            $payload,
            null,
            1,
            $tenantKey,
            $aggregateType,
            $aggregateId,
            date('Y-m-d H:i:s'),
            $correlationId,
            $causationId
        );
    }

    private function registerDefaults(): void
    {
        $this->register('thread.created', \App\Events\ThreadCreatedEvent::class, [
            \App\Modules\Forum\Domain\Event\ThreadCreated::class,
            'App\\Events\\ThreadCreatedEvent',
            'App\\Modules\\Forum\\Domain\\Event\\ThreadCreated',
        ]);
        $this->register('moderation.action', \App\Events\ModerationActionEvent::class, [
            'App\\Events\\ModerationActionEvent',
        ]);
    }
}
