<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum StatusCardVariant: string
{
    case INFO = 'info';
    case SUCCESS = 'success';
    case WARNING = 'warning';
    case DANGER = 'danger';
    case NEUTRAL = 'neutral';
    case PURPLE = 'purple';

    public function icon(): string
    {
        return match ($this) {
            self::INFO => 'fa-solid fa-circle-info',
            self::SUCCESS => 'fa-solid fa-circle-check',
            self::WARNING => 'fa-solid fa-triangle-exclamation',
            self::DANGER => 'fa-solid fa-circle-xmark',
            self::NEUTRAL => 'fa-solid fa-newspaper',
            self::PURPLE => 'fa-solid fa-bell',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function fromOrDefault(?string $value): self
    {
        if ($value === null || $value === '') {
            return self::INFO;
        }

        return self::tryFrom(trim($value)) ?? self::INFO;
    }
}
