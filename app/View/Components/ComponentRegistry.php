<?php

declare(strict_types=1);

namespace App\View\Components;

class ComponentRegistry
{
    private static ?ComponentRegistry $instance = null;

    private array $components = [];
    private array $contracts = [];
    private array $owners = [];

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
            self::$instance->registerDefaultContracts();
        }
        return self::$instance;
    }

    public function register(ComponentInterface $component, ?string $ownerId = null): void
    {
        $name = $component->getName();
        $this->components[$name] = $component;
        if ($ownerId !== null) {
            $this->owners[$name] = $ownerId;
        } else {
            unset($this->owners[$name]);
        }

        if (!isset($this->contracts[$name])) {
            $this->contracts[$name] = new ComponentContract(
                name: $name,
                category: $component->getCategory(),
                icon: $component->getIcon(),
                defaultProps: $component->getDefaultProps(),
                editableProps: $component->getEditableProps(),
                ownerPlugin: $ownerId
            );
        }
    }

    public function registerContract(ComponentContract $contract): void
    {
        $this->contracts[$contract->name] = $contract;
        if ($contract->ownerPlugin !== null) {
            $this->owners[$contract->name] = $contract->ownerPlugin;
        }
    }

    public function getContract(string $name): ?ComponentContract
    {
        return $this->contracts[$name] ?? null;
    }

    public function isSingleton(string $name): bool
    {
        $contract = $this->getContract($name);
        return $contract !== null && $contract->isSingleton;
    }

    public function isRequired(string $name): bool
    {
        $contract = $this->getContract($name);
        return $contract !== null && $contract->isRequired;
    }

    public function validateDrop(string $componentName, string $containerRoleOrType): bool
    {
        $contract = $this->getContract($componentName);
        if ($contract === null) {
            return true; 
        }
        return $contract->canBeChildOf($containerRoleOrType);
    }

    public function unregister(string $componentName): void
    {
        unset($this->components[$componentName], $this->contracts[$componentName], $this->owners[$componentName]);
    }

    public function unregisterOwner(string $ownerId): void
    {
        foreach ($this->owners as $name => $owner) {
            if ($owner === $ownerId) {
                unset($this->components[$name], $this->contracts[$name], $this->owners[$name]);
            }
        }
    }

    public function has(string $name): bool
    {
        return isset($this->components[$name]) || isset($this->contracts[$name]);
    }

    public function get(string $name): ?ComponentInterface
    {
        return $this->components[$name] ?? null;
    }

    public function getByCategory(string $category): array
    {
        $filtered = [];
        foreach ($this->components as $component) {
            if ($component->getCategory() === $category) {
                $filtered[] = $component;
            }
        }
        return $filtered;
    }

    public function all(): array
    {
        return $this->components;
    }

    public function allContracts(): array
    {
        return $this->contracts;
    }

    public function getCatalog(): array
    {
        $catalog = [];
        $handled = [];

        foreach ($this->contracts as $name => $contract) {
            $catalog[] = $contract->toArray();
            $handled[$name] = true;
        }

        foreach ($this->components as $name => $component) {
            if (isset($handled[$name])) {
                continue;
            }
            $catalog[] = [
                'name' => $name,
                'type' => 'component',
                'category' => $component->getCategory(),
                'icon' => $component->getIcon(),
                'allowed_containers' => ['*'],
                'allowed_children' => [],
                'is_singleton' => false,
                'is_required' => false,
                'required_permissions' => [],
                'supported_page_contexts' => ['*'],
                'responsive_capabilities' => ['visibility', 'order', 'span'],
                'default_props' => $component->getDefaultProps(),
                'editable_props' => $component->getEditableProps(),
                'owner_plugin' => $this->owners[$name] ?? null,
            ];
        }

        return $catalog;
    }

    public function clear(bool $withDefaults = false): void
    {
        $this->components = [];
        $this->contracts = [];
        $this->owners = [];
        if ($withDefaults) {
            $this->registerDefaultContracts();
        }
    }

    public function registerDefaultContracts(): void
    {
        $this->contracts['main-content'] = new ComponentContract(
            name: 'main-content',
            type: 'container',
            category: 'layout',
            icon: 'fa-square',
            allowedContainers: ['body_wrapper', 'section'],
            isRequired: true
        );
    }
}
