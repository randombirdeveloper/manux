<?php

declare(strict_types=1);

namespace App\Security;

use App\Core\Config;

class SuperAdminGuard
{
    public static function isSuperAdmin(int|string $userId): bool
    {
        $configuredId = Config::get('auth.super_admin_id', '1');
        return (string)$userId === (string)$configuredId;
    }
}
