<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum AttachmentStatus: int
{
    use IntStatusEnumTrait;

    case PENDING = 0;
    case ACTIVE = 1;
    case REJECTED = 2;
    case DELETED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'attachment.status.pending',
            self::ACTIVE => 'attachment.status.active',
            self::REJECTED => 'attachment.status.rejected',
            self::DELETED => 'attachment.status.deleted',
        };
    }
}
