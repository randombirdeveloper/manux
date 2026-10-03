<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Domain;

enum IncidentStatus: string
{
    case PENDING = 'pending';
    case FLAGGED = 'flagged';
    case DISMISSED = 'dismissed';
    case CONFIRMED = 'confirmed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => (string)__('content_shield.status_pending'),
            self::FLAGGED => (string)__('content_shield.status_flagged'),
            self::DISMISSED => (string)__('content_shield.status_dismissed'),
            self::CONFIRMED => (string)__('content_shield.status_confirmed'),
        };
    }
}
