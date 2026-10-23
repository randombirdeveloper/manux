<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Domain\Enums;

enum SearchMode: string
{
    case KEYWORD = 'keyword';
    case SEMANTIC = 'semantic';
    case HYBRID = 'hybrid';

    public function labelKey(): string
    {
        return match ($this) {
            self::KEYWORD => 'search_engine.mode_keyword',
            self::SEMANTIC => 'search_engine.mode_semantic',
            self::HYBRID => 'search_engine.mode_hybrid',
        };
    }
}
