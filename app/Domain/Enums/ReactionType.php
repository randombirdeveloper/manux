<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Core\Config;

enum ReactionType: string
{
    case LIKE = 'like';
    case LOVE = 'love';
    case INSIGHTFUL = 'insightful';
    case FUNNY = 'funny';
    case CELEBRATE = 'celebrate';
    case SUPPORT = 'support';

    public static function isValid(string $type): bool
    {
        if (self::tryFrom($type) !== null) {
            return true;
        }

        $custom = Config::get('features.reactions.custom_types', []);
        return is_array($custom) && in_array($type, $custom, true);
    }

    public static function values(): array
    {
        $default = array_column(self::cases(), 'value');
        $custom = Config::get('features.reactions.custom_types', []);
        if (is_array($custom) && !empty($custom)) {
            return array_values(array_unique(array_merge($default, $custom)));
        }
        return $default;
    }

    public static function getEmojiMap(): array
    {
        $defaults = [
            'like' => '👍',
            'love' => '❤️',
            'insightful' => '💡',
            'funny' => '😂',
            'celebrate' => '🎉',
            'support' => '🙌',
        ];
        $custom = Config::get('features.reactions.emoji_map', []);
        if (is_array($custom)) {
            return array_merge($defaults, $custom);
        }
        return $defaults;
    }
}
