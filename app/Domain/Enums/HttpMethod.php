<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum HttpMethod: string
{
    case GET = 'GET';
    case POST = 'POST';
    case PUT = 'PUT';
    case DELETE = 'DELETE';
    case PATCH = 'PATCH';
    case HEAD = 'HEAD';
    case OPTIONS = 'OPTIONS';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
