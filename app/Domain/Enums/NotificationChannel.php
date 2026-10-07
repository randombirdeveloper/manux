<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum NotificationChannel: string
{
    case DATABASE = 'database';
    case EMAIL = 'email';
    case WEBPUSH = 'webpush';
    case REALTIME = 'realtime';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
