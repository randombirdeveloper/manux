<?php

declare(strict_types=1);

namespace App\Services;

final class ForumStatsPolicy
{
    private const ALLOWED_ROUTES = [
        'forum.index',
        'categories.index',
    ];

    public static function shouldDisplay(?string $routeName): bool
    {
        if ($routeName === null || $routeName === '') {
            return false;
        }

        return in_array($routeName, self::ALLOWED_ROUTES, true);
    }

    public static function allowedRoutes(): array
    {
        return self::ALLOWED_ROUTES;
    }
}
