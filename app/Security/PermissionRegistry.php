<?php

declare(strict_types=1);

namespace App\Security;

use Framework\Contracts\Security\PermissionKeyInterface;
use App\Domain\Enums\SystemCapability;
use App\I18n\Translator;
use App\Security\DTO\PermissionDefinition;
use Framework\Contracts\Extension\PermissionContribution;
use InvalidArgumentException;

final class PermissionRegistry
{
    private static ?self $instance = null;
    private array $definitions = [];
    private array $aliases = [];
    private array $dynamicGroups = [];

    public function __construct()
    {
        $this->registerCoreCapabilities();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public static function setInstance(?self $instance): void
    {
        self::$instance = $instance;
    }

    public static function resetInstance(): self
    {
        self::$instance = new self();
        return self::$instance;
    }

    public function clear(): void
    {
        $this->definitions = [];
        $this->aliases = [];
        $this->dynamicGroups = [];
        $this->registerCoreCapabilities();
    }

    private function registerCoreCapabilities(): void
    {
        $this->registerEnum(SystemCapability::class, 'core');
    }

    public function registerEnum(string $enumClass, string $owner = 'core'): void
    {
        $definitions = PermissionEnumLoader::load($enumClass, $owner);
        foreach ($definitions as $definition) {
            $this->registerDefinition($definition);
        }
    }

    public function registerDefinition(PermissionDefinition $definition): void
    {
        $key = $definition->key;
        if (isset($this->definitions[$key])) {
            $existing = $this->definitions[$key];
            $existingOwnerNorm = strtolower((string)str_ireplace(['plugin', '_', '-'], '', $existing->owner));
            $newOwnerNorm = strtolower((string)str_ireplace(['plugin', '_', '-'], '', $definition->owner));
            if ($existing->owner === $definition->owner || $existingOwnerNorm === $newOwnerNorm) {
                $this->definitions[$key] = $definition;
                return;
            }
            throw new InvalidArgumentException(
                "Duplicate permission slug '{$key}' registered by '{$definition->owner}', already owned by '{$this->definitions[$key]->owner}'."
            );
        }

        $this->definitions[$key] = $definition;

        foreach ($definition->legacyAliases as $alias) {
            $this->registerAlias($alias, $key);
        }
    }

    public function registerAlias(string $alias, string $canonicalKey): void
    {
        $alias = trim($alias);
        $canonicalKey = trim($canonicalKey);

        if ($alias === '' || $canonicalKey === '') {
            throw new InvalidArgumentException('Alias and canonical key must not be empty.');
        }

        if ($alias === $canonicalKey) {
            return;
        }

        $current = $canonicalKey;
        $visited = [$alias => true];

        while (isset($this->aliases[$current])) {
            if (isset($visited[$current])) {
                throw new InvalidArgumentException("Circular alias reference detected for '{$alias}' -> '{$current}'.");
            }
            $visited[$current] = true;
            $current = $this->aliases[$current];
        }

        if ($current === $alias) {
            throw new InvalidArgumentException("Circular alias loop detected between '{$alias}' and '{$canonicalKey}'.");
        }

        $this->aliases[$alias] = $canonicalKey;
    }

    public function registerContribution(PermissionContribution|array $contribution, string $owner = 'extension'): void
    {
        if ($contribution instanceof PermissionContribution) {
            $key = $contribution->getKey();
            $label = $contribution->getLabel();
            $category = $contribution->getCategory();
            $defaultRoles = $contribution->getDefaultRoles();
            $desc = $contribution->getDescription();
            $owner = $contribution->getOwner() ?: $owner;
        } else {
            $key = (string)($contribution['key'] ?? $contribution['slug'] ?? '');
            $label = (string)($contribution['label'] ?? $contribution['name'] ?? "permissions.{$key}");
            $category = (string)($contribution['category'] ?? $contribution['group'] ?? 'general');
            $defaultRoles = (array)($contribution['default_roles'] ?? $contribution['defaultRoles'] ?? ['super_admin', 'administrator']);
            $desc = (string)($contribution['description'] ?? '');
            $owner = (string)($contribution['owner'] ?? $owner);
        }

        if ($key === '') {
            throw new InvalidArgumentException('Permission contribution missing key/slug.');
        }

        $this->registerDefinition(new PermissionDefinition(
            key: $key,
            group: $category,
            labelKey: $label,
            defaultRoles: $defaultRoles,
            descriptionKey: $desc,
            owner: $owner
        ));
    }

    public function registerDynamicGroup(string $groupKey, array $groupData, ?string $owner = null): void
    {
        if ($owner !== null) {
            $groupData['owner'] = $owner;
        }

        $this->dynamicGroups[$groupKey] = $groupData;

        $permissions = (array)($groupData['permissions'] ?? []);
        foreach ($permissions as $slug => $label) {
            if (is_string($slug) && $slug !== '') {
                $this->definitions[$slug] = new PermissionDefinition(
                    key: $slug,
                    group: $groupKey,
                    labelKey: (string)$label,
                    defaultRoles: ['super_admin', 'administrator'],
                    owner: $owner ?? 'dynamic'
                );
            }
        }
    }

    public function unregisterOwner(string $owner): void
    {
        foreach ($this->definitions as $key => $def) {
            if ($def->owner === $owner) {
                foreach ($def->legacyAliases as $alias) {
                    unset($this->aliases[$alias]);
                }
                unset($this->definitions[$key]);
            }
        }

        foreach ($this->dynamicGroups as $groupKey => $groupData) {
            if (($groupData['owner'] ?? null) === $owner) {
                unset($this->dynamicGroups[$groupKey]);
            }
        }
    }

    public function unregisterGroup(string $groupKey): void
    {
        unset($this->dynamicGroups[$groupKey]);
        foreach ($this->definitions as $key => $def) {
            if ($def->group === $groupKey) {
                unset($this->definitions[$key]);
            }
        }
    }

    public function normalize(PermissionKeyInterface|\BackedEnum|string|null $permission): string
    {
        if ($permission === null) {
            return '';
        }

        if ($permission instanceof PermissionKeyInterface) {
            $raw = $permission->key();
        } elseif ($permission instanceof \BackedEnum) {
            $raw = (string)$permission->value;
        } else {
            $raw = trim($permission);
        }

        if ($raw === '') {
            return '';
        }

        $visited = [];
        $current = $raw;
        while (isset($this->aliases[$current])) {
            if (isset($visited[$current])) {
                break;
            }
            $visited[$current] = true;
            $current = $this->aliases[$current];
        }

        return $current;
    }

    public function canonicalize(PermissionKeyInterface|\BackedEnum|string|null $permission): string
    {
        return $this->normalize($permission);
    }

    public function has(string|PermissionKeyInterface $permission): bool
    {
        $normalized = $this->normalize($permission);
        return isset($this->definitions[$normalized]) || isset($this->aliases[$normalized]);
    }

    public function get(string|PermissionKeyInterface $permission): ?PermissionDefinition
    {
        return $this->getDefinition($permission);
    }

    public function getDefinition(string|PermissionKeyInterface $permission): ?PermissionDefinition
    {
        $normalized = $this->normalize($permission);
        return $this->definitions[$normalized] ?? null;
    }

    public function getAllDefinitions(): array
    {
        return $this->definitions;
    }

    public function getAliases(): array
    {
        return $this->aliases;
    }

    public function getDynamicGroups(): array
    {
        return $this->dynamicGroups;
    }

    public function getImpliedPermissions(string|PermissionKeyInterface $permission): array
    {
        return PermissionImplicationResolver::getImpliedPermissions($permission, $this->definitions, $this);
    }

    public function getImplyingPermissions(string|PermissionKeyInterface $permission): array
    {
        return PermissionImplicationResolver::getImplyingPermissions($permission, $this->definitions, $this);
    }

    public function getGroupedCatalog(?string $locale = null, ?Translator $translator = null): array
    {
        return PermissionCatalogBuilder::build($this->definitions, $this->dynamicGroups, $locale, $translator);
    }

    public function getDefaultRoleMatrix(): array
    {
        return PermissionRoleMatrixBuilder::build($this->definitions);
    }
}
