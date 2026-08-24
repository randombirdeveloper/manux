<?php

declare(strict_types=1);

namespace App\View\Components;

class ComponentRegistry
{
    private static ?ComponentRegistry $instance = null;
    /** @var array<string, ComponentInterface> */
    private array $components = [];

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function register(ComponentInterface $component): void
    {
        $this->components[$component->getName()] = $component;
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
    }
}
