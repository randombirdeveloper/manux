<?php

declare(strict_types=1);

namespace App\Security;

use Framework\Contracts\Security\PermissionKeyInterface;
use App\Domain\Attributes\PermissionMetadata;
use App\Security\DTO\PermissionDefinition;
use InvalidArgumentException;
use ReflectionEnum;
use ReflectionEnumUnitCase;

final class PermissionEnumLoader
{
    public static function load(string $enumClass, string $owner = 'core'): array
    {
        if (!enum_exists($enumClass)) {
            throw new InvalidArgumentException("Enum class '{$enumClass}' does not exist.");
        }

        $ref = new ReflectionEnum($enumClass);
        if (!$ref->isBacked() || $ref->getBackingType()?->getName() !== 'string') {
            throw new InvalidArgumentException("Permission enum '{$enumClass}' must be a string-backed enum.");
        }

        $definitions = [];
        foreach ($ref->getCases() as $case) {
            $definitions[] = self::loadCase($case, $owner);
        }

        return $definitions;
    }

    private static function loadCase(ReflectionEnumUnitCase $case, string $owner): PermissionDefinition
    {
        $caseInstance = $case->getValue();
        $key = is_object($caseInstance) && method_exists($caseInstance, 'key')
            ? (string)$caseInstance->key()
            : (string)($caseInstance->value ?? $case->getName());

        $attrs = $case->getAttributes(PermissionMetadata::class);
        $attr = !empty($attrs) ? $attrs[0]->newInstance() : null;

        return new PermissionDefinition(
            key: $key,
            group: $attr?->group ?? 'general',
            labelKey: $attr?->labelKey ?? "permissions.{$key}",
            defaultRoles: $attr?->defaultRoles ?? ['super_admin', 'administrator'],
            descriptionKey: $attr?->descriptionKey ?? '',
            isPermanent: $attr?->isPermanent ?? false,
            isCompound: $attr?->isCompound ?? false,
            legacyAliases: $attr?->legacyAliases ?? [],
            implies: $attr?->implies ?? [],
            enumCase: $caseInstance instanceof PermissionKeyInterface ? $caseInstance : null,
            owner: $owner
        );
    }
}
