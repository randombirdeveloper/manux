<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

use BackedEnum;
use Framework\Contracts\Security\PermissionKeyInterface;

final class NavigationContribution
{
    private string $owner;
    private string $id;
    private string $location;
    private string $label;
    private string $url;
    private ?string $icon;
    private ?string $permission;
    private int $order;
    private ?string $badge;
    private array $attributes;

    public function __construct(
        string $owner,
        string $id,
        string $location,
        string $label,
        string $url,
        ?string $icon = null,
        PermissionKeyInterface|BackedEnum|string|null $permission = null,
        int $order = 50,
        ?string $badge = null,
        array $attributes = []
    ) {
        $this->owner = $owner;
        $this->id = $id;
        $this->location = $location;
        $this->label = $label;
        $this->url = $url;
        $this->icon = $icon;
        $this->permission = $permission !== null && $permission !== ''
            ? ($permission instanceof PermissionKeyInterface ? $permission->key() : ($permission instanceof BackedEnum ? (string)$permission->value : (is_object($permission) && method_exists($permission, 'key') ? (string)$permission->key() : (string)$permission)))
            : null;
        $this->order = $order;
        $this->badge = $badge;
        $this->attributes = $attributes;
    }

    public function getOwner(): string
    {
        return $this->owner;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getLocation(): string
    {
        return $this->location;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getPermission(): ?string
    {
        return $this->permission;
    }

    public function getOrder(): int
    {
        return $this->order;
    }

    public function getBadge(): ?string
    {
        return $this->badge;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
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
            'id' => $this->id,
            'location' => $this->location,
            'label' => $this->label,
            'url' => $this->url,
            'icon' => $this->icon,
            'permission' => $this->permission,
            'order' => $this->order,
            'badge' => $this->badge,
            'attributes' => $this->attributes,
        ];
    }
}
