<?php

declare(strict_types=1);

namespace App\Database;

use App\Core\Container;
use App\Exceptions\PersistenceException;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;
use App\Logging\Logger;
use App\Security\SqlInjectionGuard;
use PDO;
use PDOException;

class EntityReader
{
    private Connection $connection;
    private EntityMetadataRegistry $metadataRegistry;
    private CriteriaCompiler $criteriaCompiler;
    private Hydrator $hydrator;
    private EntityAggregateReader $aggregateReader;

    public function __construct(
        Connection $connection,
        EntityMetadataRegistry $metadataRegistry,
        CriteriaCompiler $criteriaCompiler,
        Hydrator $hydrator
    ) {
        $this->connection = $connection;
        $this->metadataRegistry = $metadataRegistry;
        $this->criteriaCompiler = $criteriaCompiler;
        $this->hydrator = $hydrator;
        $this->aggregateReader = new EntityAggregateReader(
            $connection,
            $metadataRegistry,
            $criteriaCompiler
        );
    }

    public function findBy(string $entityClass, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
    {
        SqlInjectionGuard::inspect($criteria);
        SqlInjectionGuard::inspect($orderBy);

        if ($limit !== null && $limit < 0) {
            throw new PersistenceException("Limit cannot be negative: {$limit}.");
        }
        if ($offset !== null && $offset < 0) {
            throw new PersistenceException("Offset cannot be negative: {$offset}.");
        }

        $metadata = $this->metadataRegistry->get($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);

        $params = [];
        $counter = 0;
        $whereSql = $this->criteriaCompiler->buildWhereConditions($metadata, $criteria, $params, $counter);
        $softDeleteSql = $this->criteriaCompiler->buildSoftDeleteClause($metadata, $criteria);
        $orderSql = $this->criteriaCompiler->buildOrderByClause($metadata, $orderBy);

        $limitSql = '';
        if ($limit !== null) {
            $limitSql = " LIMIT {$limit}";
            $offsetVal = $offset ?? 0;
            if ($offsetVal > 0) {
                $limitSql .= " OFFSET {$offsetVal}";
            }
        } elseif ($offset !== null && $offset > 0) {
            $unboundedLimit = $this->connection->getDriver() === 'mysql' ? (string)PHP_INT_MAX : '-1';
            $limitSql .= " LIMIT {$unboundedLimit} OFFSET {$offset}";
        }

        $sql = "SELECT * FROM {$table} WHERE 1=1{$softDeleteSql}{$whereSql}{$orderSql}{$limitSql}";

        $startTime = microtime(true);
        try {
            $stmt = $this->connection->getPdo()->prepare($sql);
            if ($stmt !== false) {
                $stmt->execute($params);
                $rows = (array)$stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $rows = [];
            }
        } catch (PDOException $e) {
            if ($softDeleteSql !== '' && str_contains(strtolower($e->getMessage()), 'no such column')) {
                $fallbackSql = "SELECT * FROM {$table} WHERE 1=1{$whereSql}{$orderSql}{$limitSql}";
                $fallbackStmt = $this->connection->getPdo()->prepare($fallbackSql);
                if ($fallbackStmt !== false) {
                    $fallbackStmt->execute($params);
                    $rows = (array)$fallbackStmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $rows = [];
                }
            } else {
                throw $e;
            }
        }

        $elapsedMs = (microtime(true) - $startTime) * 1000;
        if ($elapsedMs >= 100.0) {
            $container = Container::getInstance();
            if ($container->has(Logger::class)) {
                $logger = $container->get(Logger::class);
                if ($logger instanceof Logger) {
                    $logger->warning(__('errors.slow_query'), [
                        'sql' => $sql,
                        'elapsed_ms' => round($elapsedMs, 2),
                    ]);
                }
            }
        }

        $entities = [];
        foreach ($rows as $row) {
            $entities[] = $this->hydrator->hydrate($entityClass, (array)$row, $metadata);
        }

        return $entities;
    }

    public function count(string $entityClass, array $criteria = []): int
    {
        return $this->aggregateReader->count($entityClass, $criteria);
    }

    public function countDistinct(string $entityClass, string $column, array $criteria = []): int
    {
        return $this->aggregateReader->countDistinct($entityClass, $column, $criteria);
    }

    public function exists(string $entityClass, array $criteria = []): bool
    {
        return $this->aggregateReader->exists($entityClass, $criteria);
    }

    public function sum(string $entityClass, string $field, array $criteria = []): int|float
    {
        return $this->aggregateReader->sum($entityClass, $field, $criteria);
    }

    public function countGroupedBy(string $entityClass, string $groupByField, array $criteria = []): array
    {
        return $this->aggregateReader->countGroupedBy($entityClass, $groupByField, $criteria);
    }

    public function findLatestGroupedWithUser(
        string $entityClass,
        string $groupField,
        array $parentIds,
        string $userField = 'user_id'
    ): array {
        return $this->aggregateReader->findLatestGroupedWithUser($entityClass, $groupField, $parentIds, $userField);
    }

    public function pluck(string $entityClass, string $column, array $criteria = []): array
    {
        $args = func_get_args();
        $orderBy = $args[3] ?? [];
        $limit = $args[4] ?? null;

        SqlInjectionGuard::inspect($criteria);
        SqlInjectionGuard::inspect($orderBy);
        $metadata = $this->metadataRegistry->get($entityClass);
        $colName = $this->criteriaCompiler->resolveColumnName($metadata, $column);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $safeCol = SqlInjectionGuard::escapeIdentifier($colName);

        $params = [];
        $counter = 0;
        $whereSql = $this->criteriaCompiler->buildWhereConditions($metadata, $criteria, $params, $counter);
        $softDeleteSql = $this->criteriaCompiler->buildSoftDeleteClause($metadata, $criteria);
        $orderSql = $this->criteriaCompiler->buildOrderByClause($metadata, $orderBy);

        $sql = "SELECT {$safeCol} FROM {$table} WHERE 1=1{$softDeleteSql}{$whereSql}{$orderSql}";
        if ($limit !== null && $limit > 0) {
            $sql .= " LIMIT {$limit}";
        }

        $stmt = $this->connection->getPdo()->prepare($sql);
        if ($stmt === false) {
            return [];
        }

        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    public function chunk(string $entityClass, int $chunkSize, callable $callback, array $criteria = []): void
    {
        $metadata = $this->metadataRegistry->get($entityClass);
        $pkField = $metadata->primaryKey !== '' ? $metadata->primaryKey : 'id';
        $offset = 0;
        while (true) {
            $results = $this->findBy($entityClass, $criteria, [$pkField => 'ASC'], $chunkSize, $offset);
            if (empty($results)) {
                break;
            }
            $callback($results);
            if (count($results) < $chunkSize) {
                break;
            }
            $offset += $chunkSize;
        }
    }
}
