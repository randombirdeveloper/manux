<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\TransactionPortInterface;
use App\Domain\Entities\AuditLog;
use App\Domain\Entities\OutboxMessage;
use App\Modules\Operations\Domain\Repository\AuditLogRepositoryInterface;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;
use App\Validation\ValidationPresenceVerifierInterface;
use ReflectionClass;

class FakeEntityStore implements EntityStoreInterface, TransactionPortInterface, ValidationPresenceVerifierInterface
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
                return $this->matchesCriteria($item, $criteria);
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

    private function matchesCriteria(object $item, array $criteria): bool
    {
        foreach ($criteria as $field => $expected) {
            if ($field === '$or') {
                if (!is_array($expected) || empty($expected)) {
                    continue;
                }
                $orMatched = false;
                foreach ($expected as $subCriteria) {
                    if (is_array($subCriteria) && $this->matchesCriteria($item, $subCriteria)) {
                        $orMatched = true;
                        break;
                    }
                }
                if (!$orMatched) {
                    return false;
                }
                continue;
            }

            $actual = $item->{$field} ?? null;

            if ($expected === null) {
                if ($actual !== null) {
                    return false;
                }
                continue;
            }

            if (is_array($expected) && isset($expected['operator'])) {
                $op = strtoupper((string)$expected['operator']);
                $val = $expected['value'] ?? null;
                $matched = match ($op) {
                    '=' => $actual == $val,
                    '!=' => $actual != $val,
                    '>' => $actual > $val,
                    '>=' => $actual >= $val,
                    '<' => $actual < $val,
                    '<=' => $actual <= $val,
                    'LIKE' => is_string($actual) && is_string($val) && str_contains(strtolower($actual), strtolower(trim($val, '%'))),
                    'NOT LIKE' => !is_string($actual) || !is_string($val) || !str_contains(strtolower($actual), strtolower(trim($val, '%'))),
                    'IS NULL' => $actual === null,
                    'IS NOT NULL' => $actual !== null,
                    default => $actual == $val,
                };
                if (!$matched) {
                    return false;
                }
                continue;
            }

            if (is_array($expected) && count($expected) === 1 && !array_is_list($expected)) {
                $op = strtoupper((string)key($expected));
                $val = current($expected);
                $matched = match ($op) {
                    '=' => $actual == $val,
                    '!=' => $actual != $val,
                    '>' => $actual > $val,
                    '>=' => $actual >= $val,
                    '<' => $actual < $val,
                    '<=' => $actual <= $val,
                    'LIKE' => is_string($actual) && is_string($val) && str_contains(strtolower($actual), strtolower(trim($val, '%'))),
                    'NOT LIKE' => !is_string($actual) || !is_string($val) || !str_contains(strtolower($actual), strtolower(trim($val, '%'))),
                    default => $actual == $val,
                };
                if (!$matched) {
                    return false;
                }
                continue;
            }

            if (is_array($expected) && count($expected) === 2 && array_is_list($expected) && is_string($expected[0])) {
                $op = strtoupper(trim($expected[0]));
                if (in_array($op, ['=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE'], true)) {
                    $val = $expected[1];
                    $matched = match ($op) {
                        '=' => $actual == $val,
                        '!=' => $actual != $val,
                        '>' => $actual > $val,
                        '>=' => $actual >= $val,
                        '<' => $actual < $val,
                        '<=' => $actual <= $val,
                        'LIKE' => is_string($actual) && is_string($val) && str_contains(strtolower($actual), strtolower(trim($val, '%'))),
                        'NOT LIKE' => !is_string($actual) || !is_string($val) || !str_contains(strtolower($actual), strtolower(trim($val, '%'))),
                        default => $actual == $val,
                    };
                    if (!$matched) {
                        return false;
                    }
                    continue;
                }
            }

            if (is_array($expected)) {
                if (!in_array($actual, $expected, false)) {
                    return false;
                }
                continue;
            }

            if ($actual != $expected) {
                return false;
            }
        }

        return true;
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

    public function exists(string $entityClass, array $criteria = []): bool
    {
        return $this->count($entityClass, $criteria) > 0;
    }

    public function countGroupedBy(string $entityClass, string $groupByField, array $criteria = []): array
    {
        $list = $this->findBy($entityClass, $criteria);
        $counts = [];
        foreach ($list as $item) {
            $val = $item->{$groupByField} ?? '';
            $key = is_scalar($val) ? (string)$val : '';
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }
        return $counts;
    }

    public function findLatestGroupedWithUser(string $entityClass, string $groupField, array $parentIds, string $userField = 'user_id'): array
    {
        $cleanIds = array_map('intval', $parentIds);
        $list = $this->findBy($entityClass, [$groupField => $cleanIds], ['id' => 'DESC']);
        $result = [];
        foreach ($list as $item) {
            $gid = (int)($item->{$groupField} ?? 0);
            if (!isset($result[$gid])) {
                $uid = (int)($item->{$userField} ?? 0);
                $u = $this->find(\App\Domain\Entities\User::class, $uid);
                $result[$gid] = [
                    'user_id' => $uid,
                    'username' => $u ? (string)$u->username : '',
                    'created_at' => (string)($item->created_at ?? ''),
                ];
            }
        }
        return $result;
    }

    public function pluck(string $entityClass, string $column, array $criteria = [], array $orderBy = [], ?int $limit = null): array
    {
        $list = $this->findBy($entityClass, $criteria, $orderBy, $limit);
        $vals = [];
        foreach ($list as $item) {
            if (isset($item->{$column})) {
                $vals[] = $item->{$column};
            }
        }
        return $vals;
    }

    public function sum(string $entityClass, string $field, array $criteria = []): int|float
    {
        $list = $this->findBy($entityClass, $criteria);
        $total = 0;
        foreach ($list as $item) {
            $total += (float)($item->{$field} ?? 0);
        }
        return (float)(int)$total == $total ? (int)$total : $total;
    }

    public function increment(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        $list = $this->findBy($entityClass, $criteria);
        foreach ($list as $item) {
            $item->{$field} = ($item->{$field} ?? 0) + $amount;
        }
        return count($list);
    }

    public function decrement(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        $list = $this->findBy($entityClass, $criteria);
        foreach ($list as $item) {
            $item->{$field} = ($item->{$field} ?? 0) - $amount;
        }
        return count($list);
    }

    public function updateWhere(string $entityClass, array $values, array $criteria = []): int
    {
        $list = $this->findBy($entityClass, $criteria);
        foreach ($list as $item) {
            foreach ($values as $k => $v) {
                $item->{$k} = $v;
            }
        }
        return count($list);
    }

    public function deleteWhere(string $entityClass, array $criteria = []): int
    {
        $list = $this->findBy($entityClass, $criteria);
        foreach ($list as $item) {
            $this->delete($item);
        }
        return count($list);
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

    public function syncPivot(string $table, string $foreignKey, int|string $foreignId, string $relatedKey, array $relatedIds): void
    {
    }

    public function getPivotColumn(string $table, string $foreignKey, int|string $foreignId, string $valueColumn): array
    {
        return [];
    }

    public function deletePivot(string $table, string $foreignKey, int|string $foreignId): int
    {
        return 0;
    }

    public function tableUpsert(string $table, array $data, array $uniqueKeys): void
    {
    }

    public function tableFindOne(string $table, array $criteria = []): ?array
    {
        return null;
    }

    public function tableFind(string $table, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
    {
        return [];
    }

    public function tableDelete(string $table, array $criteria = []): int
    {
        return 0;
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
        if ($ref->hasProperty('key_name')) {
            $key = $ref->getProperty('key_name')->getValue($entity);
            if ($key !== '' && $key !== null) {
                return $key;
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

    public function getCount(string $table, string $column, mixed $value, mixed $excludeId = null, ?string $idColumn = null): int
    {
        $entityClass = 'App\\Domain\\Entities\\' . ucfirst(rtrim($table, 's'));
        if (!class_exists($entityClass)) {
            return 0;
        }
        $records = $this->findBy($entityClass, [$column => $value]);
        if ($excludeId !== null) {
            $idCol = $idColumn ?? 'id';
            $records = array_filter($records, static function (object $entity) use ($excludeId, $idCol): bool {
                $id = property_exists($entity, $idCol) ? $entity->{$idCol} : null;
                return (string)$id !== (string)$excludeId;
            });
        }
        return count($records);
    }

    public function findByUser(int $userId, int $limit = 50, int $offset = 0): array
    {
        return $this->findBy(AuditLog::class, ['user_id' => $userId], ['created_at' => 'DESC'], $limit, $offset);
    }

    public function findByEntity(string $entityType, string $entityId): array
    {
        return $this->findBy(AuditLog::class, ['entity_type' => $entityType, 'entity_id' => $entityId]);
    }

    public function countAll(): int
    {
        return count($this->findAll(AuditLog::class));
    }

    public function append(string $eventType, array $payload, int $tenantId = 1): object
    {
        $message = new OutboxMessage();
        $message->event_name = $eventType;
        $message->payload = (string)json_encode($payload, JSON_UNESCAPED_UNICODE);
        $message->status = \App\Domain\Enums\OutboxStatus::PENDING->value;
        $message->tenant_id = $tenantId;
        $this->save($message);
        return $message;
    }

    public function fetchPending(int $limit = 50): array
    {
        return $this->findBy(OutboxMessage::class, ['status' => \App\Domain\Enums\OutboxStatus::PENDING->value], ['id' => 'ASC'], $limit);
    }

    public function markProcessed(int $id): void
    {
        $msg = $this->find(OutboxMessage::class, $id);
        if ($msg) {
            $msg->status = \App\Domain\Enums\OutboxStatus::PROCESSED->value;
            $this->save($msg);
        }
    }

    public function markFailed(int $id, string $error): void
    {
        $msg = $this->find(OutboxMessage::class, $id);
        if ($msg) {
            $msg->status = \App\Domain\Enums\OutboxStatus::FAILED->value;
            $msg->error = $error;
            $this->save($msg);
        }
    }

    public function query(string $table, ?string $alias = null): \App\Database\Query\QueryBuilder
    {
        return (new \App\Database\Query\QueryBuilder())->table($table, $alias);
    }

    public function batchInsert(string $table, array $rows): int
    {
        return count($rows);
    }
}
