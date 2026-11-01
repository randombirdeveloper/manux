<?php

declare(strict_types=1);

namespace App\Security\DTO;

use Framework\Contracts\Security\PermissionKeyInterface;

final class PermissionDefinition
{
    public function __construct(
        public readonly string $key,
        public readonly string $group,
        public readonly string $labelKey,
        public readonly array $defaultRoles = ['super_admin', 'administrator'],
        public readonly string $descriptionKey = '',
        public readonly bool $isPermanent = false,
        public readonly bool $isCompound = false,
        public readonly array $legacyAliases = [],
        public readonly array $implies = [],
        public readonly ?PermissionKeyInterface $enumCase = null,
        public readonly string $owner = 'core'
    ) {
    }

    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'group' => $this->group,
            'label_key' => $this->labelKey,
            'default_roles' => $this->defaultRoles,
            'description_key' => $this->descriptionKey,
            'is_permanent' => $this->isPermanent,
            'is_compound' => $this->isCompound,
            'legacy_aliases' => $this->legacyAliases,
            'implies' => $this->implies,
            'owner' => $this->owner,
        ];
    }
}
