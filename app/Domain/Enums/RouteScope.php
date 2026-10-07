<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum RouteScope: string
{
    case PUBLIC = 'public';
    case MEMBER = 'member';
    case ADMIN = 'admin';
    case API = 'api';
    case INTERNAL = 'internal';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
