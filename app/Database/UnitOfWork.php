<?php

declare(strict_types=1);

namespace App\Database;

use App\Infrastructure\Persistence\Metadata\EntityMetadata;
use ReflectionClass;
use ReflectionProperty;

class UnitOfWork
{
    private static array $reflectionCache = [];
    private array $pendingInserts = [];
    private array $pendingUpdates = [];
    private array $pendingDeletes = [];
    private array $identityMap = [];

    public function getReflection(object|string $entityOrClass): ReflectionClass
    {
        $className = is_object($entityOrClass) ? $entityOrClass::class : $entityOrClass;
        if (!class_exists($className)) {
            throw new \InvalidArgumentException("Entity class '{$className}' does not exist.");
        }
        if (!isset(self::$reflectionCache[$className])) {
            self::$reflectionCache[$className] = new ReflectionClass($className);
        }

        return self::$reflectionCache[$className];
    }

    public function getPrimaryKeyProperty(ReflectionClass $ref, EntityMetadata $metadata): ?ReflectionProperty
    {
        if ($metadata->primaryKey !== null && $ref->hasProperty($metadata->primaryKey)) {
            return $ref->getProperty($metadata->primaryKey);
        }

        return null;
    }

    public function getVersionProperty(ReflectionClass $ref, EntityMetadata $metadata): ?ReflectionProperty
    {
        if ($metadata->versionProperty !== null && $ref->hasProperty($metadata->versionProperty)) {
            return $ref->getProperty($metadata->versionProperty);
        }

        return null;
    }

    public function getEntityId(object $entity, EntityMetadata $metadata): mixed
    {
        $ref = $this->getReflection($entity);
        $primaryKey = $this->getPrimaryKeyProperty($ref, $metadata);
        return $primaryKey ? $primaryKey->getValue($entity) : null;
    }

    public function scheduleInsert(object $entity): void
    {
        if (!in_array($entity, $this->pendingInserts, true)) {
            $this->pendingInserts[] = $entity;
        }
    }

    public function scheduleUpdate(object $entity): void
    {
        if (!in_array($entity, $this->pendingUpdates, true)) {
            $this->pendingUpdates[] = $entity;
        }
    }

    public function scheduleDelete(object $entity): void
    {
        if (!in_array($entity, $this->pendingDeletes, true)) {
            $this->pendingDeletes[] = $entity;
        }
    }

    public function getPendingInserts(): array
    {
        return $this->pendingInserts;
    }

    public function getPendingUpdates(): array
    {
        return $this->pendingUpdates;
    }

    public function getPendingDeletes(): array
    {
        return $this->pendingDeletes;
    }

    public function clearPending(): void
    {
        $this->pendingInserts = [];
        $this->pendingUpdates = [];
        $this->pendingDeletes = [];
    }

    public function getIdentity(string $entityClass, mixed $id): ?object
    {
        if ($id !== null && isset($this->identityMap[$entityClass][$id])) {
            return $this->identityMap[$entityClass][$id];
        }
        return null;
    }

    public function setIdentity(string $entityClass, mixed $id, object $entity): void
    {
        if ($id !== null) {
            $this->identityMap[$entityClass][$id] = $entity;
        }
    }

    public function removeIdentity(string $entityClass, mixed $id): void
    {
        if ($id !== null) {
            unset($this->identityMap[$entityClass][$id]);
        }
    }

    public function clearIdentityMap(?string $entityClass = null): void
    {
        if ($entityClass !== null) {
            $this->identityMap[$entityClass] = [];
        } else {
            $this->identityMap = [];
        }
    }

    public function clear(): void
    {
        $this->clearPending();
        $this->clearIdentityMap();
    }
}
