<?php

declare(strict_types=1);

namespace App\I18n;

use DateTimeInterface;

final class NumericDateTimeFormatter
{
    public function format(
        DateTimeInterface $dt,
        string $pattern,
        string $role,
        string $hourCycle,
        bool $showSeconds
    ): string {
        $year = $dt->format('Y');
        $month = $dt->format('m');
        $day = $dt->format('d');

        $dateStr = match ($pattern) {
            'DD.MM.YYYY', '21.09.2026' => "{$day}.{$month}.{$year}",
            'MM/DD/YYYY', '09/21/2026' => "{$month}/{$day}/{$year}",
            default => "{$year}-{$month}-{$day}",
        };

        if ($role === DateTimeFormatterInterface::ROLE_DATE) {
            return $dateStr;
        }

        $timeStr = $this->formatTimePart($dt, $hourCycle === '12' ? '12' : '24', $showSeconds);
        if ($role === DateTimeFormatterInterface::ROLE_TIME) {
            return $timeStr;
        }

        return "{$dateStr} {$timeStr}";
    }

    public function formatTimePart(DateTimeInterface $dt, string $hourCycle, bool $showSeconds): string
    {
        if ($hourCycle === '12') {
            return $showSeconds ? $dt->format('h:i:s A') : $dt->format('h:i A');
        }

        return $showSeconds ? $dt->format('H:i:s') : $dt->format('H:i');
    }
}
