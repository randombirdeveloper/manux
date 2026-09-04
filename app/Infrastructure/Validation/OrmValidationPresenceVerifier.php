<?php

declare(strict_types=1);

namespace App\Infrastructure\Validation;

use App\Application\Contracts\EntityStoreInterface;
use App\Validation\ValidationPresenceVerifierInterface;

final class OrmValidationPresenceVerifier implements ValidationPresenceVerifierInterface
{
    public function __construct(private readonly EntityStoreInterface $entityStore)
    {
    }

    public function getCount(string $table, string $column, mixed $value, mixed $excludeId = null, ?string $idColumn = null): int
    {
        $entityClass = 'App\\Domain\\Entities\\' . ucfirst(rtrim($table, 's'));
        if (!class_exists($entityClass)) {
            return 0;
        }

        $records = $this->entityStore->findBy($entityClass, [$column => $value]);
        if ($excludeId !== null) {
            $idCol = $idColumn ?? 'id';
            $records = array_filter($records, static function (object $entity) use ($excludeId, $idCol): bool {
                $id = property_exists($entity, $idCol) ? $entity->{$idCol} : null;
                return (string)$id !== (string)$excludeId;
            });
        }

        return count($records);
    }
}
