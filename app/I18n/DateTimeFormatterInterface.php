<?php

declare(strict_types=1);

namespace App\I18n;

interface DateTimeFormatterInterface
{
    public const ROLE_DATE = DateTimeFormatRole::DATE->value;
    public const ROLE_DATE_TIME = DateTimeFormatRole::DATE_TIME->value;
    public const ROLE_TIME = DateTimeFormatRole::TIME->value;
    public const ROLE_RELATIVE = DateTimeFormatRole::RELATIVE->value;
    public const ROLE_MACHINE = DateTimeFormatRole::MACHINE->value;

    public function format(
        mixed $dateTime,
        string $role = self::ROLE_DATE_TIME,
        ?string $locale = null,
        ?string $timezone = null,
        ?array $options = null
    ): string;

    public function formatSemantic(
        mixed $dateTime,
        string $role = self::ROLE_DATE_TIME,
        ?string $locale = null,
        ?string $timezone = null,
        ?array $options = null
    ): string;

    public function formatDateOnly(
        mixed $dateTime,
        ?string $locale = null,
        ?array $options = null
    ): string;

    public function formatOrdinal(int $day, string $monthName, int $year): string;
}
