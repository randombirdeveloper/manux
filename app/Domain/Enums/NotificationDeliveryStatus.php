<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum NotificationDeliveryStatus: int
{
    use IntStatusEnumTrait;

    case PENDING = 0;
    case SENT = 1;
    case FAILED = 2;
    case SKIPPED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'notification_delivery.status.pending',
            self::SENT => 'notification_delivery.status.sent',
            self::FAILED => 'notification_delivery.status.failed',
            self::SKIPPED => 'notification_delivery.status.skipped',
        };
    }
}
