<?php

declare(strict_types=1);

namespace App\Plugins\Registry;

use DateTimeImmutable;
use DateTimeZone;

final class CronExpressionEvaluator
{
    public static function isDue(string $expression, ?DateTimeImmutable $currentTime = null, ?DateTimeZone $timeZone = null): bool
    {
        $timezone = $timeZone ?? new DateTimeZone(date_default_timezone_get());
        $now = ($currentTime ?? new DateTimeImmutable('now', $timezone))->setTimezone($timezone);

        $parts = preg_split('/\s+/', trim($expression));
        if ($parts === false || count($parts) !== 5) {
            return false;
        }

        [$minuteExpr, $hourExpr, $dayExpr, $monthExpr, $weekdayExpr] = $parts;

        $currentMinute = (int)$now->format('i');
        $currentHour = (int)$now->format('G');
        $currentDay = (int)$now->format('j');
        $currentMonth = (int)$now->format('n');
        $currentWeekday = (int)$now->format('w');

        return self::matchesField($minuteExpr, $currentMinute, 0, 59)
            && self::matchesField($hourExpr, $currentHour, 0, 23)
            && self::matchesField($dayExpr, $currentDay, 1, 31)
            && self::matchesField($monthExpr, $currentMonth, 1, 12)
            && self::matchesWeekdayField($weekdayExpr, $currentWeekday);
    }

    private static function matchesField(string $expression, int $currentValue, int $min, int $max): bool
    {
        if ($expression === '*') {
            return true;
        }

        $items = explode(',', $expression);
        foreach ($items as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }

            if (str_starts_with($item, '*/')) {
                $step = (int)substr($item, 2);
                if ($step > 0 && ($currentValue - $min) % $step === 0) {
                    return true;
                }
                continue;
            }

            if (str_contains($item, '-')) {
                $rangeParts = explode('-', $item);
                if (count($rangeParts) === 2) {
                    $start = (int)$rangeParts[0];
                    $end = (int)$rangeParts[1];
                    if ($currentValue >= $start && $currentValue <= $end) {
                        return true;
                    }
                }
                continue;
            }

            if (is_numeric($item) && (int)$item === $currentValue) {
                return true;
            }
        }

        return false;
    }

    private static function matchesWeekdayField(string $expression, int $currentWeekday): bool
    {
        if ($expression === '*') {
            return true;
        }

        $items = explode(',', $expression);
        foreach ($items as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }

            if (str_starts_with($item, '*/')) {
                $step = (int)substr($item, 2);
                if ($step > 0 && ($currentWeekday % $step === 0 || ($currentWeekday === 0 && 7 % $step === 0))) {
                    return true;
                }
                continue;
            }

            if (str_contains($item, '-')) {
                $rangeParts = explode('-', $item);
                if (count($rangeParts) === 2) {
                    $start = (int)$rangeParts[0];
                    $end = (int)$rangeParts[1];
                    $normalizedWeekday = ($currentWeekday === 0 && $end === 7) ? 7 : $currentWeekday;
                    if ($normalizedWeekday >= $start && $normalizedWeekday <= $end) {
                        return true;
                    }
                }
                continue;
            }

            if (is_numeric($item)) {
                $val = (int)$item;
                if ($val === 7 && $currentWeekday === 0) {
                    return true;
                }
                if ($val === $currentWeekday) {
                    return true;
                }
            }
        }

        return false;
    }
}
