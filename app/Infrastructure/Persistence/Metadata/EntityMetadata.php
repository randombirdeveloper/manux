<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Metadata;

final class EntityMetadata
{
    public function __construct(
        public readonly string $entityClass,
        public readonly string $table,
        public readonly ?string $primaryKey,
        public readonly ?string $versionProperty,
        public readonly ?string $softDeleteColumn,
        public readonly array $columns
    ) {
    }

    public function columnForProperty(string $property): string
    {
        return (string)($this->columns[$property]['name'] ?? $property);
    }

    public function propertyForColumn(string $column): ?string
    {
        foreach ($this->columns as $property => $definition) {
            if (($definition['name'] ?? $property) === $column) {
                return (string)$property;
            }
        }

        return null;
    }
}
