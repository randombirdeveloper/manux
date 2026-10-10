<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Enums;

enum MediaListKind: string
{
    case COLLECTION = 'collection';
    case TIER = 'tier';

    public function labelKey(): string
    {
        return match ($this) {
            self::COLLECTION => 'media.discovery.badge_collection',
            self::TIER => 'media.discovery.badge_tier',
        };
    }
}
