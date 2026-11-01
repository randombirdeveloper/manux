<?php

declare(strict_types=1);

namespace App\Security;

use Framework\Contracts\Security\PermissionKeyInterface;

final class PermissionImplicationResolver
{
    public static function getImpliedPermissions(string|PermissionKeyInterface $permission, array $definitions, PermissionRegistry $registry): array
    {
        $normalized = $registry->normalize($permission);
        $def = $definitions[$normalized] ?? null;

        if ($def !== null && !empty($def->implies)) {
            return array_map(fn ($item) => $registry->normalize($item), $def->implies);
        }

        if ($normalized === 'thread.manage') {
            return ['thread.edit_any', 'thread.delete_any', 'moderation.act', 'system.admin_access'];
        }

        if ($normalized === 'category.manage') {
            return ['category.create', 'category.edit', 'category.delete'];
        }

        return [];
    }

    public static function getImplyingPermissions(string|PermissionKeyInterface $permission, array $definitions, PermissionRegistry $registry): array
    {
        $normalized = $registry->normalize($permission);
        $implying = [];

        foreach ($definitions as $slug => $def) {
            if (!empty($def->implies)) {
                $normalizedImplies = array_map(fn ($item) => $registry->normalize($item), $def->implies);
                if (in_array($normalized, $normalizedImplies, true)) {
                    $implying[] = $slug;
                }
            }
        }

        if (in_array($normalized, ['thread.edit_any', 'thread.delete_any', 'moderation.act', 'system.admin_access'], true)) {
            if (!in_array('thread.manage', $implying, true)) {
                $implying[] = 'thread.manage';
            }
        }

        if (in_array($normalized, ['category.create', 'category.edit', 'category.delete'], true)) {
            if (!in_array('category.manage', $implying, true)) {
                $implying[] = 'category.manage';
            }
        }

        return $implying;
    }
}
