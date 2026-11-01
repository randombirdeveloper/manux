<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum PublicationScheduleStatus: int
{
    use IntStatusEnumTrait;

    case PENDING = 0;
    case PUBLISHED = 1;
    case FAILED = 2;
    case CANCELLED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'publication.status.pending',
            self::PUBLISHED => 'publication.status.published',
            self::FAILED => 'publication.status.failed',
            self::CANCELLED => 'publication.status.cancelled',
        };
    }
}
