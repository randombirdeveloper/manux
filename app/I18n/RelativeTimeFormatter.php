<?php

declare(strict_types=1);

namespace App\I18n;

use App\Shared\Domain\Clock\ClockInterface;
use DateTimeImmutable;
use DateTimeInterface;

final class RelativeTimeFormatter
{
    public function format(DateTimeInterface $dt, string $locale, ?ClockInterface $clock = null): ?string
    {
        $now = $clock !== null
            ? $clock->now()->setTimezone($dt->getTimezone())
            : new DateTimeImmutable('now', $dt->getTimezone());
        $diff = $now->getTimestamp() - $dt->getTimestamp();
        $lang = strtolower(substr($locale, 0, 2));

        if ($diff < 0) {
            return null;
        }

        if ($diff < 60) {
            return match ($lang) {
                'tr' => 'az önce',
                'de' => 'gerade eben',
                default => 'just now',
            };
        }

        if ($diff < 3600) {
            $mins = (int)floor($diff / 60);
            return match ($lang) {
                'tr' => "{$mins} dakika önce",
                'de' => "vor {$mins} Minuten",
                default => "{$mins} minutes ago",
            };
        }

        if ($diff < 86400) {
            $hours = (int)floor($diff / 3600);
            return match ($lang) {
                'tr' => "{$hours} saat önce",
                'de' => "vor {$hours} Stunden",
                default => "{$hours} hours ago",
            };
        }

        if ($diff < 172800) {
            $timeStr = $dt->format('H:i');
            return match ($lang) {
                'tr' => "Dün, {$timeStr}",
                'de' => "Gestern, {$timeStr}",
                default => "Yesterday, {$timeStr}",
            };
        }

        return null;
    }
}
