<?php

declare(strict_types=1);

namespace App\Domain\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS_CONSTANT | Attribute::TARGET_METHOD | Attribute::TARGET_CLASS)]
class PermissionMetadata
{
    public function __construct(
        public readonly string $group,
        public readonly string $labelKey,
        public readonly array $defaultRoles = ['super_admin', 'administrator'],
        public readonly string $descriptionKey = '',
        public readonly bool $isPermanent = false,
        public readonly bool $isCompound = false,
        public readonly array $legacyAliases = [],
        public readonly array $implies = []
    ) {
    }
}
