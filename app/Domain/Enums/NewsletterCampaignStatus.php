<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum NewsletterCampaignStatus: int
{
    use IntStatusEnumTrait;

    case DRAFT = 0;
    case QUEUED = 1;
    case SENDING = 2;
    case COMPLETED = 3;
    case FAILED = 4;

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'newsletter.status.draft',
            self::QUEUED => 'newsletter.status.queued',
            self::SENDING => 'newsletter.status.sending',
            self::COMPLETED => 'newsletter.status.completed',
            self::FAILED => 'newsletter.status.failed',
        };
    }
}
