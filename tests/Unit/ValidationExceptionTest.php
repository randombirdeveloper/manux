<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\ValidationException;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

class ValidationExceptionTest extends TestCase
{
    public function testDefaultMessageLocalizationTurkish(): void
    {
        if (app()->has(Translator::class)) {
            app()->get(Translator::class)->setLocale('tr');
        }

        $ex = new ValidationException(['field' => ['Hata']]);
        $this->assertSame(422, $ex->getStatusCode());
        $this->assertSame('Verilen veriler geçersizdir.', $ex->getMessage());
        $this->assertSame(['field' => ['Hata']], $ex->getErrors());
    }

    public function testDefaultMessageLocalizationEnglish(): void
    {
        if (app()->has(Translator::class)) {
            app()->get(Translator::class)->setLocale('en');
        }

        $ex = new ValidationException(['field' => ['Error']]);
        $this->assertSame('The given data was invalid.', $ex->getMessage());
    }

    public function testDefaultMessageLocalizationGerman(): void
    {
        if (app()->has(Translator::class)) {
            app()->get(Translator::class)->setLocale('de');
        }

        $ex = new ValidationException(['field' => ['Fehler']]);
        $this->assertSame('Die angegebenen Daten waren ungültig.', $ex->getMessage());
    }

    public function testLegacyMessageOverriddenByLocalization(): void
    {
        if (app()->has(Translator::class)) {
            app()->get(Translator::class)->setLocale('tr');
        }

        $ex = new ValidationException(['field' => ['Hata']], 'The given data was invalid.');
        $this->assertSame('Verilen veriler geçersizdir.', $ex->getMessage());
    }

    public function testCustomMessagePreserved(): void
    {
        $ex = new ValidationException(['field' => ['Hata']], 'Özel doğrulama hatası mesajı');
        $this->assertSame('Özel doğrulama hatası mesajı', $ex->getMessage());
    }
}
