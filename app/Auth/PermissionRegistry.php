<?php

declare(strict_types=1);

namespace App\Auth;

use App\Security\PermissionRegistry as BasePermissionRegistry;

final class PermissionRegistry
{
    public static function getInstance(): BasePermissionRegistry
    {
        return BasePermissionRegistry::getInstance();
    }
}
