<?php

declare(strict_types=1);

namespace App\Application\Admin\Roles;

use App\I18n\Translator;
use App\Security\PermissionRegistry;

final class PermissionCatalogService
{
    public function __construct(
        private readonly Translator $translator
    ) {
    }

    public static function registerGroup(string $groupKey, array $groupData, ?string $owner = null): void
    {
        PermissionRegistry::getInstance()->registerDynamicGroup($groupKey, $groupData, $owner);
    }

    public static function unregisterOwner(string $owner): void
    {
        PermissionRegistry::getInstance()->unregisterOwner($owner);
    }

    public static function unregisterGroup(string $groupKey): void
    {
        PermissionRegistry::getInstance()->unregisterGroup($groupKey);
    }

    public static function clearGroups(): void
    {
    }

    public static function getDynamicGroups(): array
    {
        return PermissionRegistry::getInstance()->getDynamicGroups();
    }

    public function getPermissionGroups(?string $locale = null): array
    {
        return PermissionRegistry::getInstance()->getGroupedCatalog($locale, $this->translator);
    }
}
