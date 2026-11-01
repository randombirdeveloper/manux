<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum ReportStatus: int
{
    use IntStatusEnumTrait;

    case PENDING = 0;
    case INVESTIGATING = 1;
    case RESOLVED = 2;
    case DISMISSED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'report.status.pending',
            self::INVESTIGATING => 'report.status.investigating',
            self::RESOLVED => 'report.status.resolved',
            self::DISMISSED => 'report.status.dismissed',
        };
    }
}
