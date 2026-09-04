<?php

declare(strict_types=1);

namespace App\View\Components;

class ComponentRegistry
{
    private static ?ComponentRegistry $instance = null;

    private array $components = [];
    private array $owners = [];

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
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
    }

    public function unregister(string $componentName): void
    {
        unset($this->components[$componentName], $this->owners[$componentName]);
    }

    public function unregisterOwner(string $ownerId): void
    {
        foreach ($this->owners as $name => $owner) {
            if ($owner === $ownerId) {
                unset($this->components[$name], $this->owners[$name]);
            }
        }
    }

    public function has(string $name): bool
    {
        return isset($this->components[$name]);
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

    public function getCatalog(): array
    {
        $catalog = [];
        foreach ($this->components as $name => $component) {
            $catalog[] = [
                'name' => $name,
                'category' => $component->getCategory(),
                'icon' => $component->getIcon(),
                'default_props' => $component->getDefaultProps(),
                'editable_props' => $component->getEditableProps(),
            ];
        }
        return $catalog;
    }

    public function clear(): void
    {
        $this->components = [];
        $this->owners = [];
    }
}

