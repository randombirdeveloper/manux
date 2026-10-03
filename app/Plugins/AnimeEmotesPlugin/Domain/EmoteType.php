<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin\Domain;

enum EmoteType: string
{
    case EMOJI = 'emoji';
    case GIF = 'gif';
    case STICKER = 'sticker';

    public function label(): string
    {
        return match ($this) {
            self::EMOJI => (string)__('anime_emotes.type_emoji'),
            self::GIF => (string)__('anime_emotes.type_gif'),
            self::STICKER => (string)__('anime_emotes.type_sticker'),
        };
    }
}
