<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class PermissionContribution
{
    private string $owner;
    private string $key;
    private string $label;
    private string $description;
    private string $category;
    private array $defaultRoles;

    public function __construct(
        string $owner,
        string $key,
        string $label,
        string $description = '',
        string $category = 'general',
        array $defaultRoles = ['admin']
    ) {
        $this->owner = $owner;
        $this->key = $key;
        $this->label = $label;
        $this->description = $description;
        $this->category = $category;
        $this->defaultRoles = $defaultRoles;
    }

    public function getOwner(): string
    {
        return $this->owner;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getDefaultRoles(): array
    {
        return $this->defaultRoles;
    }

    public function withOwner(string $owner): self
    {
        $clone = clone $this;
        $clone->owner = $owner;
        return $clone;
    }

    public function toArray(): array
    {
        return [
            'owner' => $this->owner,
            'key' => $this->key,
            'label' => $this->label,
            'description' => $this->description,
            'category' => $this->category,
            'defaultRoles' => $this->defaultRoles,
        ];
    }
}
