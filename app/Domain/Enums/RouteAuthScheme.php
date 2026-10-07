<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum RouteAuthScheme: string
{
    case PUBLIC = 'public';
    case GUEST = 'guest';
    case USER = 'user';
    case MODERATOR = 'moderator';
    case ADMIN = 'admin';
    case API = 'api';
    case API_PUBLIC = 'api.public';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
