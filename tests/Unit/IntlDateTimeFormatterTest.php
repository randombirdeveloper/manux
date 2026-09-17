<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Entities\LocalizationPolicy;
use App\I18n\DateTimeFormatterInterface;
use App\I18n\IntlDateTimeFormatterAdapter;
use PHPUnit\Framework\TestCase;

final class IntlDateTimeFormatterTest extends TestCase
{
    private IntlDateTimeFormatterAdapter $formatter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->formatter = new IntlDateTimeFormatterAdapter();
    }

    public function testFormatsDatesAcrossLocalesInLongStyle(): void
    {
        $policy = LocalizationPolicy::createManagedDefault('default', 'tr');
        $this->formatter->setPolicy($policy);

        $date = '2026-09-21 14:35:00';

        $tr = $this->formatter->format($date, DateTimeFormatterInterface::ROLE_DATE, 'tr');
        $this->assertSame('21 Eylül 2026', $tr);

        $uk = $this->formatter->format($date, DateTimeFormatterInterface::ROLE_DATE, 'en-GB');
        $this->assertSame('21 September 2026', $uk);

        $us = $this->formatter->format($date, DateTimeFormatterInterface::ROLE_DATE, 'en-US');
        $this->assertSame('September 21, 2026', $us);

        $de = $this->formatter->format($date, DateTimeFormatterInterface::ROLE_DATE, 'de');
        $this->assertSame('21. September 2026', $de);
    }

    public function testFormatsNumericPattern(): void
    {
        $policy = LocalizationPolicy::createManagedDefault('default', 'tr');
        $policy->date_mode = 'numeric';
        $policy->date_numeric_pattern = 'YYYY-MM-DD';
        $this->formatter->setPolicy($policy);

        $date = '2026-09-21 14:35:00';
        $this->assertSame('2026-09-21', $this->formatter->format($date, DateTimeFormatterInterface::ROLE_DATE));

        $policy->date_numeric_pattern = 'DD.MM.YYYY';
        $this->assertSame('21.09.2026', $this->formatter->format($date, DateTimeFormatterInterface::ROLE_DATE));
    }

    public function testEnglishOrdinalFormatting(): void
    {
        $policy = LocalizationPolicy::createManagedDefault('default', 'en');
        $policy->date_english_ordinal = 1;
        $this->formatter->setPolicy($policy);

        $date = '2026-11-21 14:00:00';
        $enResult = $this->formatter->format($date, DateTimeFormatterInterface::ROLE_DATE, 'en-GB');
        $this->assertSame('21st of November 2026', $enResult);

        $trResult = $this->formatter->format($date, DateTimeFormatterInterface::ROLE_DATE, 'tr');
        $this->assertSame('21 Kasım 2026', $trResult);

        $this->assertSame('1st of January 2026', $this->formatter->format('2026-01-01', DateTimeFormatterInterface::ROLE_DATE, 'en-GB'));
        $this->assertSame('2nd of January 2026', $this->formatter->format('2026-01-02', DateTimeFormatterInterface::ROLE_DATE, 'en-GB'));
        $this->assertSame('3rd of January 2026', $this->formatter->format('2026-01-03', DateTimeFormatterInterface::ROLE_DATE, 'en-GB'));
        $this->assertSame('4th of January 2026', $this->formatter->format('2026-01-04', DateTimeFormatterInterface::ROLE_DATE, 'en-GB'));
        $this->assertSame('11th of January 2026', $this->formatter->format('2026-01-11', DateTimeFormatterInterface::ROLE_DATE, 'en-GB'));
        $this->assertSame('12th of January 2026', $this->formatter->format('2026-01-12', DateTimeFormatterInterface::ROLE_DATE, 'en-GB'));
        $this->assertSame('13th of January 2026', $this->formatter->format('2026-01-13', DateTimeFormatterInterface::ROLE_DATE, 'en-GB'));
        $this->assertSame('22nd of January 2026', $this->formatter->format('2026-01-22', DateTimeFormatterInterface::ROLE_DATE, 'en-GB'));
        $this->assertSame('23rd of January 2026', $this->formatter->format('2026-01-23', DateTimeFormatterInterface::ROLE_DATE, 'en-GB'));
        $this->assertSame('31st of January 2026', $this->formatter->format('2026-01-31', DateTimeFormatterInterface::ROLE_DATE, 'en-GB'));
    }

    public function testSemanticHtmlOutput(): void
    {
        $policy = LocalizationPolicy::createManagedDefault('default', 'tr');
        $this->formatter->setPolicy($policy);

        $date = '2026-09-21 14:35:00';
        $semantic = $this->formatter->formatSemantic($date, DateTimeFormatterInterface::ROLE_DATE, 'tr');

        $this->assertStringStartsWith('<time datetime="', $semantic);
        $this->assertStringContainsString('21 Eylül 2026', $semantic);
        $this->assertStringEndsWith('</time>', $semantic);
    }

    public function testEmptyOrInvalidDatesReturnBlank(): void
    {
        $this->assertSame('', $this->formatter->format(null));
        $this->assertSame('', $this->formatter->format(''));
        $this->assertSame('', $this->formatter->format('0000-00-00 00:00:00'));
        $this->assertSame('', $this->formatter->format('invalid-date-string'));
    }

    public function testDateOnlyPreservesCalendarDay(): void
    {
        $dateOnly = '2026-09-21';
        $formatted = $this->formatter->formatDateOnly($dateOnly, 'tr');
        $this->assertSame('21 Eylül 2026', $formatted);
    }

    public function testLegacyCompatibilityMode(): void
    {
        $policy = LocalizationPolicy::createDefault('default');
        $this->formatter->setPolicy($policy);

        $date = '2026-09-21 14:35:00';
        $legacyTr = format_localized_date($date, 'tr');
        $this->assertSame('21 Eyl 2026', $legacyTr);

        $legacyEn = format_localized_date($date, 'en');
        $this->assertSame('Sep 21, 2026', $legacyEn);
    }
}
