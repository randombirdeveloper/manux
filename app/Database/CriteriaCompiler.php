<?php

declare(strict_types=1);

namespace App\Database;

use App\Exceptions\PersistenceException;
use App\Infrastructure\Persistence\Metadata\EntityMetadata;
use App\Security\SqlInjectionGuard;
use BackedEnum;

class CriteriaCompiler
{
    public function resolveColumnName(EntityMetadata $metadata, string $field): string
    {
        if (isset($metadata->columns[$field])) {
            return (string)($metadata->columns[$field]['name'] ?? $field);
        }

        foreach ($metadata->columns as $prop => $def) {
            if (($def['name'] ?? $prop) === $field) {
                return $field;
            }
        }

        if ($metadata->primaryKey !== null && ($field === $metadata->primaryKey || $field === 'id')) {
            return $metadata->primaryKey;
        }

        if ($metadata->softDeleteColumn !== null && $field === $metadata->softDeleteColumn) {
            return $metadata->softDeleteColumn;
        }

        throw new PersistenceException("Field '{$field}' is not a mapped column for entity {$metadata->entityClass}.");
    }

    public function criteriaHasField(EntityMetadata $metadata, array $criteria, string $column): bool
    {
        $prop = $metadata->propertyForColumn($column);
        if (array_key_exists($column, $criteria)) {
            return true;
        }
        if ($prop !== null && array_key_exists($prop, $criteria)) {
            return true;
        }
        if (isset($criteria['$or']) && is_array($criteria['$or'])) {
            foreach ($criteria['$or'] as $sub) {
                if (is_array($sub) && $this->criteriaHasField($metadata, $sub, $column)) {
                    return true;
                }
            }
        }
        return false;
    }

    public function buildWhereConditions(EntityMetadata $metadata, array $criteria, array &$params, int &$counter): string
    {
        $sql = '';

        foreach ($criteria as $field => $value) {
            if ($field === '$or') {
                if (!is_array($value) || empty($value)) {
                    continue;
                }
                $orGroups = [];
                foreach ($value as $groupCriteria) {
                    if (!is_array($groupCriteria) || empty($groupCriteria)) {
                        continue;
                    }
                    $groupSql = $this->buildWhereConditions($metadata, $groupCriteria, $params, $counter);
                    if (str_starts_with($groupSql, ' AND ')) {
                        $groupInner = substr($groupSql, 5);
                        $orGroups[] = "({$groupInner})";
                    }
                }
                if (!empty($orGroups)) {
                    $sql .= " AND (" . implode(' OR ', $orGroups) . ")";
                }
                continue;
            }

            $safeField = SqlInjectionGuard::escapeIdentifier($this->resolveColumnName($metadata, (string)$field));

            if ($value instanceof BackedEnum) {
                $value = $value->value;
            }

            if ($value === null) {
                $sql .= " AND {$safeField} IS NULL";
                continue;
            }

            if (is_array($value) && isset($value['operator'])) {
                $op = strtoupper(trim((string)$value['operator']));
                if ($op === 'IS NULL') {
                    $sql .= " AND {$safeField} IS NULL";
                    continue;
                }
                if ($op === 'IS NOT NULL') {
                    $sql .= " AND {$safeField} IS NOT NULL";
                    continue;
                }
                if (!in_array($op, ['=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE'], true)) {
                    throw new PersistenceException("Unsupported operator '{$op}' for field '{$field}'.");
                }
                $pName = 'p_' . $safeField . '_' . $counter++;
                $sql .= " AND {$safeField} {$op} :{$pName}";
                $params[$pName] = $value['value'] ?? null;
                continue;
            }

            if (is_array($value) && count($value) === 1 && !array_is_list($value)) {
                $rawOp = (string)key($value);
                $op = strtoupper(trim($rawOp));
                if (in_array($op, ['=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE'], true)) {
                    $pName = 'p_' . $safeField . '_' . $counter++;
                    $sql .= " AND {$safeField} {$op} :{$pName}";
                    $params[$pName] = current($value);
                    continue;
                }
            }

            if (is_array($value) && count($value) === 2 && array_is_list($value) && is_string($value[0])) {
                $op = strtoupper(trim($value[0]));
                if (in_array($op, ['=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE'], true)) {
                    $pName = 'p_' . $safeField . '_' . $counter++;
                    $sql .= " AND {$safeField} {$op} :{$pName}";
                    $params[$pName] = $value[1];
                    continue;
                }
            }

            if (is_array($value)) {
                if (empty($value)) {
                    $sql .= " AND 1=0";
                } else {
                    $inKeys = [];
                    foreach (array_values($value) as $inVal) {
                        $pName = 'p_' . $safeField . '_' . $counter++;
                        $inKeys[] = ":{$pName}";
                        $params[$pName] = is_scalar($inVal) || $inVal === null ? $inVal : json_encode($inVal);
                    }
                    $sql .= " AND {$safeField} IN (" . implode(', ', $inKeys) . ")";
                }
                continue;
            }

            $pName = 'p_' . $safeField . '_' . $counter++;
            $sql .= " AND {$safeField} = :{$pName}";
            $params[$pName] = is_bool($value) ? ($value ? 1 : 0) : $value;
        }

        return $sql;
    }

    public function buildSoftDeleteClause(EntityMetadata $metadata, array $criteria, string $prefix = ''): string
    {
        $softDeleteCol = $metadata->softDeleteColumn;
        if ($softDeleteCol !== null && !$this->criteriaHasField($metadata, $criteria, $softDeleteCol)) {
            $safeSoftCol = SqlInjectionGuard::escapeIdentifier($softDeleteCol);
            return " AND ({$prefix}{$safeSoftCol} IS NULL OR {$prefix}{$safeSoftCol} = '' OR {$prefix}{$safeSoftCol} = '0')";
        }
        return '';
    }

    public function buildOrderByClause(EntityMetadata $metadata, array $orderBy): string
    {
        if (empty($orderBy)) {
            return '';
        }

        $orderParts = [];
        foreach ($orderBy as $field => $direction) {
            $col = $this->resolveColumnName($metadata, (string)$field);
            $safeField = SqlInjectionGuard::escapeIdentifier($col);
            $dir = strtoupper(trim((string)$direction));
            if ($dir !== 'ASC' && $dir !== 'DESC') {
                throw new PersistenceException("Order direction must be ASC or DESC, got '{$direction}'.");
            }
            $orderParts[] = "{$safeField} {$dir}";
        }

        return " ORDER BY " . implode(', ', $orderParts);
    }
}
