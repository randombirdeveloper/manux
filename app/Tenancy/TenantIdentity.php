<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Domain\Entities\Tenant;
use App\Domain\Enums\TenantStatus;

final class TenantIdentity
{
    public function __construct(
        private readonly int $id,
        private readonly string $slug,
        private readonly string $name,
        private readonly bool $isActive = true,
        private readonly bool $isDefault = false,
        private readonly ?Tenant $entity = null
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function getEntity(): ?Tenant
    {
        return $this->entity;
    }

    public static function default(): self
    {
        return new self(
            id: 1,
            slug: 'default',
            name: 'Default Tenant',
            isActive: true,
            isDefault: true,
            entity: null
        );
    }

    public static function fromSlug(
        string $slug,
        int $id = 1,
        string $name = 'Default',
        bool $isActive = true,
        ?Tenant $entity = null
    ): self {
        $normalized = (new TenantResolver())->normalize($slug);
        return new self(
            id: $id,
            slug: $normalized,
            name: $name,
            isActive: $isActive,
            isDefault: $normalized === 'default',
            entity: $entity
        );
    }

    public static function fromEntity(Tenant $tenant): self
    {
        $id = (int)($tenant->id ?? 1);
        $slug = (new TenantResolver())->normalize($tenant->slug ?? 'default');
        $name = $tenant->name ?? 'Default';
        $isActive = $tenant->isActive();
        $isDefault = $slug === 'default';

        return new self(
            id: $id,
            slug: $slug,
            name: $name,
            isActive: $isActive,
            isDefault: $isDefault,
            entity: $tenant
        );
    }
}
