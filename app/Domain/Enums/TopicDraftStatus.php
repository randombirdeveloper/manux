<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum TopicDraftStatus: int
{
    use IntStatusEnumTrait;

    case SAVED = 0;
    case ACTIVE = 1;
    case PUBLISHED = 2;
    case DISCARDED = 3;

    public function label(): string
    {
        return match ($this) {
            self::SAVED => 'draft.status.saved',
            self::ACTIVE => 'draft.status.active',
            self::PUBLISHED => 'draft.status.published',
            self::DISCARDED => 'draft.status.discarded',
        };
    }
}
