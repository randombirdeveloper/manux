<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Metadata;

use App\Exceptions\PersistenceException;

final class EntityMetadataRegistry
{
    private array $metadata = [];

    public function __construct(?array $definitions = null)
    {
        $definitions ??= (array)\App\Core\ConfigLoader::loadFile(\App\Core\Path::entityMetadata());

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
        $canonical = $this->resolveCanonicalClass($entityClass);
        if (!isset($this->metadata[$canonical])) {
            throw new PersistenceException(__('errors.entity_metadata_missing', ['entity' => $entityClass]));
        }

        return $this->metadata[$canonical];
    }

    public function has(string $entityClass): bool
    {
        $canonical = $this->resolveCanonicalClass($entityClass);
        return isset($this->metadata[$canonical]);
    }

    public function all(): array
    {
        return $this->metadata;
    }

    private function resolveCanonicalClass(string $entityClass): string
    {
        if (isset($this->metadata[$entityClass])) {
            return $entityClass;
        }

        if (str_starts_with($entityClass, 'App\\Modules\\')) {
            $parts = explode('\\', $entityClass);
            $shortName = end($parts);
            $legacy = 'App\\Domain\\Entities\\' . $shortName;
            if (isset($this->metadata[$legacy])) {
                return $legacy;
            }
        }

        if (str_starts_with($entityClass, 'App\\Domain\\Entities\\')) {
            $shortName = substr($entityClass, strlen('App\\Domain\\Entities\\'));
            foreach (array_keys($this->metadata) as $mappedClass) {
                if (str_ends_with($mappedClass, '\\' . $shortName)) {
                    return $mappedClass;
                }
            }
        }

        return $entityClass;
    }
}
