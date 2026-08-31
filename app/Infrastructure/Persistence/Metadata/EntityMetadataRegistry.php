<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Metadata;

use App\Exceptions\PersistenceException;

final class EntityMetadataRegistry
{
    private array $metadata = [];

    public function __construct(?array $definitions = null)
    {
        $definitions ??= require __DIR__ . '/entity_metadata.php';

        foreach ($definitions as $entityClass => $definition) {
            $this->metadata[$entityClass] = new EntityMetadata(
                $entityClass,
                (string)$definition['table'],
                isset($definition['primary_key']) ? (string)$definition['primary_key'] : null,
                isset($definition['version']) ? (string)$definition['version'] : null,
                isset($definition['soft_delete']) ? (string)$definition['soft_delete'] : null,
                (array)$definition['columns']
            );
        }
    }

    public function get(string $entityClass): EntityMetadata
    {
        if (!isset($this->metadata[$entityClass])) {
            throw new PersistenceException(__('errors.entity_metadata_missing', ['entity' => $entityClass]));
        }

        return $this->metadata[$entityClass];
    }

    public function has(string $entityClass): bool
    {
        return isset($this->metadata[$entityClass]);
    }

    public function all(): array
    {
        return $this->metadata;
    }
}
