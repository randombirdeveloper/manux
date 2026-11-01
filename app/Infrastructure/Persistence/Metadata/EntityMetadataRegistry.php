<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Metadata;

use App\Exceptions\PersistenceException;

final class EntityMetadataRegistry
{
    private static ?array $defaultMetadata = null;
    private array $metadata = [];
    private bool $loaded = false;

    public function __construct(?array $definitions = null)
    {
        if ($definitions !== null) {
            $this->hydrateDefinitions($definitions);
            $this->loaded = true;
        }
    }

    private function ensureLoaded(): void
    {
        if ($this->loaded) {
            return;
        }
        $this->loaded = true;
        if (self::$defaultMetadata !== null) {
            $this->metadata = self::$defaultMetadata;
            return;
        }
        $resolvedDefinitions = (array)\App\Core\ConfigLoader::loadFile(\App\Core\Path::entityMetadata());
        $this->hydrateDefinitions($resolvedDefinitions);
        self::$defaultMetadata = $this->metadata;
    }

    private function hydrateDefinitions(array $resolvedDefinitions): void
    {
        foreach ($resolvedDefinitions as $entityClass => $definition) {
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
        $this->ensureLoaded();
        $canonical = $this->resolveCanonicalClass($entityClass);
        if (!isset($this->metadata[$canonical])) {
            throw new PersistenceException(__('errors.entity_metadata_missing', ['entity' => $entityClass]));
        }

        return $this->metadata[$canonical];
    }

    public function has(string $entityClass): bool
    {
        $this->ensureLoaded();
        $canonical = $this->resolveCanonicalClass($entityClass);
        return isset($this->metadata[$canonical]);
    }

    public function all(): array
    {
        $this->ensureLoaded();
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
