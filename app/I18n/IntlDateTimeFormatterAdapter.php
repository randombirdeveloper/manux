<?php

declare(strict_types=1);

namespace App\I18n;

use App\Domain\Entities\LocalizationPolicy;
use App\Modules\Operations\Domain\Repository\LocalizationPolicyRepositoryInterface;
use App\Shared\Domain\Clock\ClockInterface;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Throwable;

class IntlDateTimeFormatterAdapter implements DateTimeFormatterInterface
{
    private ?LocalizationPolicyRepositoryInterface $policyRepository;
    private ?LocalizationPolicy $cachedPolicy = null;
    private ?ClockInterface $clock = null;
    private string $defaultTimezone = 'UTC';
    private RelativeTimeFormatter $relativeFormatter;
    private StandardDateTimeFormatter $standardFormatter;
    private NumericDateTimeFormatter $numericFormatter;

    public function __construct(
        ?LocalizationPolicyRepositoryInterface $policyRepository = null,
        string|ClockInterface|null $timezoneOrClock = null,
        ?ClockInterface $clock = null,
        ?RelativeTimeFormatter $relativeFormatter = null,
        ?StandardDateTimeFormatter $standardFormatter = null,
        ?NumericDateTimeFormatter $numericFormatter = null
    ) {
        $this->policyRepository = $policyRepository;
        if ($timezoneOrClock instanceof ClockInterface) {
            $this->clock = $timezoneOrClock;
        } elseif (is_string($timezoneOrClock) && $timezoneOrClock !== '') {
            $this->defaultTimezone = $timezoneOrClock;
            $this->clock = $clock;
        } else {
            $this->clock = $clock;
        }

        $this->relativeFormatter = $relativeFormatter ?? new RelativeTimeFormatter();
        $this->standardFormatter = $standardFormatter ?? new StandardDateTimeFormatter();
        $this->numericFormatter = $numericFormatter ?? new NumericDateTimeFormatter();
    }

    public function setPolicy(?LocalizationPolicy $policy): void
    {
        $this->cachedPolicy = $policy;
    }

    public function getActivePolicy(?string $tenantId = null): LocalizationPolicy
    {
        if ($this->cachedPolicy !== null) {
            return $this->cachedPolicy;
        }

        $tenant = $tenantId ?? $this->resolveCurrentTenantId();
        if ($this->policyRepository !== null) {
            try {
                $policy = $this->policyRepository->findByTenantId($tenant);
                if ($policy !== null) {
                    $this->cachedPolicy = $policy;
                    return $policy;
                }
            } catch (Throwable) {
                $this->cachedPolicy = LocalizationPolicy::createDefault($tenant);
                return $this->cachedPolicy;
            }
        }

        $this->cachedPolicy = LocalizationPolicy::createDefault($tenant);
        return $this->cachedPolicy;
    }

    public function format(
        mixed $dateTime,
        string $role = self::ROLE_DATE_TIME,
        ?string $locale = null,
        ?string $timezone = null,
        ?array $options = null
    ): string {
        $dt = $this->parseDateTime($dateTime, $timezone);
        if ($dt === null) {
            return '';
        }

        if ($role === self::ROLE_MACHINE) {
            return $dt->format(DateTimeInterface::ATOM);
        }

        $policy = $this->getActivePolicy();
        $effectiveLocale = $this->resolveEffectiveLocale($policy, $locale);
        $effectiveTimezone = $timezone ?? $policy->date_timezone;
        $tzObj = new DateTimeZone($this->sanitizeTimezone($effectiveTimezone));
        $dt = $dt->setTimezone($tzObj);

        $style = (string)($options['style'] ?? $policy->date_style);
        $hourCycle = (string)($options['hour_cycle'] ?? $policy->date_hour_cycle);
        $showSeconds = isset($options['show_seconds']) ? !empty($options['show_seconds']) : !empty($policy->date_show_seconds);
        $englishOrdinal = isset($options['english_ordinal']) ? !empty($options['english_ordinal']) : !empty($policy->date_english_ordinal);
        $mode = (string)($options['mode'] ?? $policy->date_mode);

        if ($role === self::ROLE_RELATIVE) {
            $rel = $this->relativeFormatter->format($dt, $effectiveLocale, $this->clock);
            if ($rel !== null) {
                return $rel;
            }
            $role = self::ROLE_DATE_TIME;
        }

        if ($mode === 'numeric') {
            $numPattern = (string)($options['numeric_pattern'] ?? $policy->date_numeric_pattern);
            return $this->numericFormatter->format($dt, $numPattern, $role, $hourCycle, $showSeconds);
        }

        if ($englishOrdinal && $this->isEnglishLocale($effectiveLocale) && ($role === self::ROLE_DATE || $role === self::ROLE_DATE_TIME)) {
            $monthName = DateTimeLocaleData::EN_MONTHS_LONG[(int)$dt->format('n')];
            $ordDate = $this->formatOrdinal((int)$dt->format('j'), $monthName, (int)$dt->format('Y'));
            if ($role === self::ROLE_DATE) {
                return $ordDate;
            }
            $timePart = $this->standardFormatter->formatTimePart($dt, $hourCycle, $showSeconds);
            return "{$ordDate}, {$timePart}";
        }

        return $this->standardFormatter->format($dt, $role, $style, $effectiveLocale, $hourCycle, $showSeconds);
    }

    public function formatSemantic(
        mixed $dateTime,
        string $role = self::ROLE_DATE_TIME,
        ?string $locale = null,
        ?string $timezone = null,
        ?array $options = null
    ): string {
        $dt = $this->parseDateTime($dateTime, $timezone);
        if ($dt === null) {
            return '';
        }

        $iso = sanitize($dt->format(DateTimeInterface::ATOM));
        $display = sanitize($this->format($dt, $role, $locale, $timezone, $options));

        return trim(\App\Core\FileLoader::capture('theme.default.ui.semantic_time', [
            'iso' => $iso,
            'display' => $display,
        ]));
    }

    public function formatDateOnly(
        mixed $dateTime,
        ?string $locale = null,
        ?array $options = null
    ): string {
        $dt = $this->parseDateTime($dateTime, 'UTC');
        if ($dt === null) {
            return '';
        }

        return $this->format($dt, self::ROLE_DATE, $locale, 'UTC', $options);
    }

    public function formatOrdinal(int $day, string $monthName, int $year): string
    {
        $suffix = match ($day) {
            1, 21, 31 => 'st',
            2, 22 => 'nd',
            3, 23 => 'rd',
            default => 'th',
        };

        return "{$day}{$suffix} of {$monthName} {$year}";
    }

    private function parseDateTime(mixed $dateTime, ?string $timezone = null): ?DateTimeImmutable
    {
        if ($dateTime === null || $dateTime === '' || $dateTime === false) {
            return null;
        }

        if ($dateTime instanceof DateTimeImmutable) {
            return $dateTime;
        }

        if ($dateTime instanceof DateTime) {
            return DateTimeImmutable::createFromMutable($dateTime);
        }

        $sourceTz = new DateTimeZone($this->sanitizeTimezone($timezone ?? $this->defaultTimezone));

        if (is_int($dateTime) || (is_string($dateTime) && ctype_digit($dateTime))) {
            return (new DateTimeImmutable('@' . (string)$dateTime))->setTimezone($sourceTz);
        }

        if (is_string($dateTime)) {
            $trimmed = trim($dateTime);
            if ($trimmed === '' || $trimmed === '0000-00-00 00:00:00' || $trimmed === '0000-00-00') {
                return null;
            }

            try {
                if (preg_match('/[Zz]|[+-]\d{2}:?\d{2}$/', $trimmed)) {
                    return new DateTimeImmutable($trimmed);
                }

                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
                    return new DateTimeImmutable($trimmed . ' 00:00:00', new DateTimeZone('UTC'));
                }

                return new DateTimeImmutable($trimmed, $sourceTz);
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }

    private function resolveEffectiveLocale(LocalizationPolicy $policy, ?string $explicitLocale): string
    {
        if ($explicitLocale !== null && $explicitLocale !== '') {
            if (str_contains($explicitLocale, '-') || str_contains($explicitLocale, '_')) {
                return str_replace('_', '-', $explicitLocale);
            }
            $code = strtolower($explicitLocale);
            $map = $policy->getDateLocaleMap();
            return $map[$code] ?? $explicitLocale;
        }

        if ($policy->date_mode === 'fixed_locale') {
            return $policy->date_fixed_locale;
        }

        $current = function_exists('current_locale') ? current_locale() : 'tr';
        $short = strtolower(substr($current, 0, 2));
        $map = $policy->getDateLocaleMap();

        return $map[$short] ?? match ($short) {
            'tr' => 'tr-TR',
            'de' => 'de-DE',
            default => 'en-GB',
        };
    }

    private function isEnglishLocale(string $locale): bool
    {
        return str_starts_with(strtolower($locale), 'en');
    }

    private function sanitizeTimezone(string $timezone): string
    {
        $trimmed = trim($timezone);
        if ($trimmed === '') {
            return 'UTC';
        }

        if (in_array($trimmed, timezone_identifiers_list(), true)) {
            return $trimmed;
        }

        return 'UTC';
    }

    private function resolveCurrentTenantId(): string
    {
        if (function_exists('app') && app()->has('tenant_id')) {
            return (string)app()->get('tenant_id');
        }

        return 'default';
    }
}
