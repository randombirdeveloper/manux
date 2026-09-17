<?php

declare(strict_types=1);

namespace App\I18n;

use DateTimeInterface;

final class StandardDateTimeFormatter
{
    public function format(
        DateTimeInterface $dt,
        string $role,
        string $style,
        string $locale,
        string $hourCycle,
        bool $showSeconds
    ): string {
        $lang = strtolower(substr($locale, 0, 2));
        $isUS = strtolower($locale) === 'en-us';

        $day = (int)$dt->format('j');
        $monthNum = (int)$dt->format('n');
        $year = (int)$dt->format('Y');
        $weekdayNum = (int)$dt->format('N');

        $datePart = match ($lang) {
            'tr' => match ($style) {
                'short' => sprintf('%02d.%02d.%d', $day, $monthNum, $year),
                'medium' => $day . ' ' . (DateTimeLocaleData::TR_MONTHS_SHORT[$monthNum] ?? '') . ' ' . $year,
                'full' => $day . ' ' . (DateTimeLocaleData::TR_MONTHS_LONG[$monthNum] ?? '') . ' ' . $year . ' ' . (DateTimeLocaleData::TR_DAYS_LONG[$weekdayNum] ?? ''),
                default => $day . ' ' . (DateTimeLocaleData::TR_MONTHS_LONG[$monthNum] ?? '') . ' ' . $year,
            },
            'de' => match ($style) {
                'short' => sprintf('%02d.%02d.%s', $day, $monthNum, substr((string)$year, -2)),
                'medium' => sprintf('%02d. %s %d', $day, DateTimeLocaleData::DE_MONTHS_SHORT[$monthNum] ?? '', $year),
                'full' => (DateTimeLocaleData::DE_DAYS_LONG[$weekdayNum] ?? '') . ', ' . $day . '. ' . (DateTimeLocaleData::DE_MONTHS_LONG[$monthNum] ?? '') . ' ' . $year,
                default => $day . '. ' . (DateTimeLocaleData::DE_MONTHS_LONG[$monthNum] ?? '') . ' ' . $year,
            },
            default => match ($style) {
                'short' => $isUS ? sprintf('%02d/%02d/%d', $monthNum, $day, $year) : sprintf('%02d/%02d/%d', $day, $monthNum, $year),
                'medium' => $isUS
                    ? (DateTimeLocaleData::EN_MONTHS_SHORT[$monthNum] ?? '') . ' ' . $day . ', ' . $year
                    : $day . ' ' . (DateTimeLocaleData::EN_MONTHS_SHORT[$monthNum] ?? '') . ' ' . $year,
                'full' => (DateTimeLocaleData::EN_DAYS_LONG[$weekdayNum] ?? '') . ', ' . ($isUS
                    ? (DateTimeLocaleData::EN_MONTHS_LONG[$monthNum] ?? '') . ' ' . $day . ', ' . $year
                    : $day . ' ' . (DateTimeLocaleData::EN_MONTHS_LONG[$monthNum] ?? '') . ' ' . $year),
                default => $isUS
                    ? (DateTimeLocaleData::EN_MONTHS_LONG[$monthNum] ?? '') . ' ' . $day . ', ' . $year
                    : $day . ' ' . (DateTimeLocaleData::EN_MONTHS_LONG[$monthNum] ?? '') . ' ' . $year,
            },
        };

        if ($role === DateTimeFormatterInterface::ROLE_DATE) {
            return $datePart;
        }

        $effectiveHourCycle = $hourCycle === 'locale' ? ($isUS ? '12' : '24') : $hourCycle;
        $timePart = $this->formatTimePart($dt, $effectiveHourCycle, $showSeconds);

        if ($role === DateTimeFormatterInterface::ROLE_TIME) {
            return $timePart;
        }

        return "{$datePart}, {$timePart}";
    }

    public function formatTimePart(DateTimeInterface $dt, string $hourCycle, bool $showSeconds): string
    {
        if ($hourCycle === '12') {
            return $showSeconds ? $dt->format('h:i:s A') : $dt->format('h:i A');
        }

        return $showSeconds ? $dt->format('H:i:s') : $dt->format('H:i');
    }
}
