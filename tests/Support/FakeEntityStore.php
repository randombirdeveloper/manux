<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Contracts\EntityStoreInterface;
use ReflectionClass;

class FakeEntityStore implements EntityStoreInterface
{
    private array $entities = [];
    private array $autoIncrements = [];
    private array $pending = [];

    public function persist(object $entity): void
    {
        $this->save($entity);
    }

    public function remove(object $entity): void
    {
        $class = $entity::class;
        $id = $this->extractId($entity);
        if ($id !== null && isset($this->entities[$class][$id])) {
            unset($this->entities[$class][$id]);
        }
    }

    public function save(object $entity): void
    {
        $class = $entity::class;
        $id = $this->extractId($entity);
        if ($id === null || $id === 0) {
            $id = $this->nextId($class);
            $this->assignId($entity, $id);
        }
        $this->entities[$class][$id] = $entity;
    }

    public function delete(object $entity): void
    {
        $this->remove($entity);
    }

    public function flush(): void
    {
        foreach ($this->pending as $entity) {
            $this->save($entity);
        }
        $this->pending = [];
    }

    public function find(string $entityClass, mixed $id): ?object
    {
        if ($id === null) {
            return null;
        }
        return $this->entities[$entityClass][$id] ?? null;
    }

    public function findOneBy(string $entityClass, array $criteria = []): ?object
    {
        $results = $this->findBy($entityClass, $criteria, [], 1);
        return $results[0] ?? null;
    }

    public function findAll(string $entityClass, array $criteria = [], array $orderBy = []): array
    {
        return $this->findBy($entityClass, $criteria, $orderBy);
    }

    public function findBy(string $entityClass, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
    {
        $list = array_values($this->entities[$entityClass] ?? []);
        if ($criteria !== []) {
            $list = array_values(array_filter($list, function (object $item) use ($criteria): bool {
                foreach ($criteria as $field => $expected) {
                    $actual = $item->{$field} ?? null;
                    if (is_array($expected)) {
                        if (!in_array($actual, $expected, false)) {
                            return false;
                        }
                    } elseif ($actual != $expected) {
                        return false;
                    }
                }
                return true;
            }));
        }

        if ($orderBy !== []) {
            foreach ($orderBy as $field => $direction) {
                $isDesc = strtoupper((string)$direction) === 'DESC';
                usort($list, static function (object $a, object $b) use ($field, $isDesc): int {
                    $valA = $a->{$field} ?? null;
                    $valB = $b->{$field} ?? null;
                    $cmp = $valA <=> $valB;
                    return $isDesc ? -$cmp : $cmp;
                });
            }
        }

        if ($offset !== null || $limit !== null) {
            $list = array_slice($list, $offset ?? 0, $limit);
        }

        return $list;
    }

    public function chunk(string $entityClass, int $chunkSize, callable $callback, array $criteria = []): void
    {
        $all = $this->findBy($entityClass, $criteria);
        foreach (array_chunk($all, max(1, $chunkSize)) as $chunk) {
            $callback($chunk);
        }
    }

    public function count(string $entityClass, array $criteria = []): int
    {
        return count($this->findBy($entityClass, $criteria));
    }

    public function transactional(callable $operation): mixed
    {
        return $operation();
    }

    public function clear(): void
    {
        $this->entities = [];
        $this->autoIncrements = [];
    }

    private function extractId(object $entity): mixed
    {
        $ref = new ReflectionClass($entity);
        if ($ref->hasProperty('id')) {
            return $ref->getProperty('id')->getValue($entity);
        }
        if ($ref->hasProperty('user_id') && $ref->hasProperty('badge_id')) {
            $userId = $ref->getProperty('user_id')->getValue($entity);
            $badgeId = $ref->getProperty('badge_id')->getValue($entity);
            if ($userId !== 0 || $badgeId !== 0) {
                return $userId . '_' . $badgeId;
            }
        }
        return spl_object_id($entity);
    }

    private function assignId(object $entity, int $id): void
    {
        $ref = new ReflectionClass($entity);
        if ($ref->hasProperty('id')) {
            $prop = $ref->getProperty('id');
            $prop->setValue($entity, $id);
        }
    }

    private function nextId(string $class): int
    {
        $this->autoIncrements[$class] ??= 0;
        return ++$this->autoIncrements[$class];
    }
}
