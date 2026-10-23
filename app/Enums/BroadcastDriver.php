<?php

declare(strict_types=1);

namespace App\Enums;

enum BroadcastDriver: string
{
    case Local = 'local';
    case Mercure = 'mercure';
    case Disabled = 'disabled';

    public static function fromConfig(string $value): self
    {
        $normalized = strtolower(trim($value));
        return match ($normalized) {
            'local', 'file', 'ringbuffer', 'polling' => self::Local,
            'mercure', 'sse' => self::Mercure,
            default => self::Disabled,
        };
    }
}
