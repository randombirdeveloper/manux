<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Domain;

enum MatchType: string
{
    case NORMALIZED = 'normalized';
    case EXACT = 'exact';
    case REGEX = 'regex';

    public function label(): string
    {
        return match ($this) {
            self::NORMALIZED => (string)__('content_shield.match_type_normalized'),
            self::EXACT => (string)__('content_shield.match_type_exact'),
            self::REGEX => (string)__('content_shield.match_type_regex'),
        };
    }
}
