<?php

declare(strict_types=1);

namespace App\Database;

use App\Infrastructure\Persistence\Metadata\EntityMetadata;
use ReflectionNamedType;

class Hydrator
{
    public function __construct(private readonly UnitOfWork $unitOfWork)
    {
    }

    public function hydrate(string $entityClass, array $row, EntityMetadata $metadata): object
    {
        $ref = $this->unitOfWork->getReflection($entityClass);
        $pkProp = $this->unitOfWork->getPrimaryKeyProperty($ref, $metadata);
        $pkColumn = $pkProp ? $metadata->columnForProperty($pkProp->getName()) : null;

        $idVal = ($pkColumn !== null && array_key_exists($pkColumn, $row)) ? $row[$pkColumn] : null;

        $existing = $this->unitOfWork->getIdentity($entityClass, $idVal);
        $instance = $existing ?? $ref->newInstanceWithoutConstructor();

        foreach ($metadata->columns as $propertyName => $definition) {
            $prop = $ref->getProperty((string)$propertyName);
            $columnName = (string)($definition['name'] ?? $propertyName);
            if (array_key_exists($columnName, $row)) {
                $val = $row[$columnName];
                $type = $prop->getType();
                if ($val === null && $type instanceof ReflectionNamedType && !$type->allowsNull()) {
                    $val = match ($type->getName()) {
                        'string' => '',
                        'int' => 0,
                        'bool' => false,
                        'float' => 0.0,
                        'array' => [],
                        default => null,
                    };
                } elseif ($type instanceof ReflectionNamedType && $type->getName() === 'bool') {
                    $val = (bool)$val;
                } elseif ($type instanceof ReflectionNamedType && $type->getName() === 'int' && $val !== null) {
                    $val = (int)$val;
                }
                if ($val !== null || ($type instanceof ReflectionNamedType && $type->allowsNull()) || $type === null) {
                    $prop->setValue($instance, $val);
                }
            }
        }

        if ($idVal !== null) {
            $this->unitOfWork->setIdentity($entityClass, $idVal, $instance);
        }

        return $instance;
    }
}
