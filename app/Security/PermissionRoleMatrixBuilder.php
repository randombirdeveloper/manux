<?php

declare(strict_types=1);

namespace App\Security;

use App\Domain\Enums\SystemCapability;

final class PermissionRoleMatrixBuilder
{
    public static function build(array $definitions): array
    {
        $matrix = [
            'super_admin' => [],
            'administrator' => [],
            'moderator' => [],
            'vip' => [],
            'member' => [],
            'guest' => [],
            'banned' => [],
        ];

        foreach ($definitions as $slug => $def) {
            $matrix['super_admin'][] = (string)$slug;

            foreach ($def->defaultRoles as $role) {
                $roleCode = match ($role) {
                    'admin', 'administrator' => 'administrator',
                    'super_admin', 'superadmin' => 'super_admin',
                    'moderator', 'mod' => 'moderator',
                    'vip', 'vip_member' => 'vip',
                    'member' => 'member',
                    'guest' => 'guest',
                    'banned' => 'banned',
                    default => $role,
                };

                if (isset($matrix[$roleCode]) && !in_array((string)$slug, $matrix[$roleCode], true)) {
                    if ($roleCode === 'administrator' && (string)$slug === SystemCapability::ROOT->value && $def->isPermanent) {
                        continue;
                    }
                    $matrix[$roleCode][] = (string)$slug;
                }
            }
        }

        return $matrix;
    }
}
