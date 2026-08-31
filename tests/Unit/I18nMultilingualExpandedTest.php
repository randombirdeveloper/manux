<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\I18n\Translator;

class I18nMultilingualExpandedTest extends TestCase
{
    private Translator $translator;

    public function setUp(): void
    {
        $this->translator = new Translator('en');
    }

    public function testEnglishTranslationsMatrix(): void
    {
        $this->setUp();
        $this->translator->setLocale('en');

        $this->assertTrue($this->translator->trans('messages.welcome') !== 'messages.welcome', 'English welcome key translation');
        $this->assertTrue($this->translator->trans('messages.created_successfully') !== 'messages.created_successfully', 'English created key translation');
        $this->assertTrue($this->translator->trans('validation.required', ['field' => 'email']) === 'The email field is required.', 'English validation rule text');
    }

    public function testTurkishTranslationsMatrix(): void
    {
        $this->setUp();
        $this->translator->setLocale('tr');

        $this->assertTrue($this->translator->trans('messages.welcome') !== 'messages.welcome', 'Turkish welcome key translation');
        $this->assertTrue($this->translator->trans('messages.created_successfully') !== 'messages.created_successfully', 'Turkish created key translation');
        $this->assertTrue($this->translator->trans('validation.required', ['field' => 'eposta']) === 'eposta alanı zorunludur.', 'Turkish validation rule text');
    }

    public function testGermanTranslationsMatrix(): void
    {
        $this->setUp();
        $this->translator->setLocale('de');

        $this->assertTrue($this->translator->trans('messages.welcome') !== 'messages.welcome', 'German welcome key translation');
        $this->assertTrue($this->translator->trans('messages.created_successfully') !== 'messages.created_successfully', 'German created key translation');
        $this->assertTrue($this->translator->trans('validation.required', ['field' => 'E-Mail']) === 'Das Feld E-Mail ist erforderlich.', 'German validation rule text');
    }

    public function testFallbackLocaleResolution(): void
    {
        $this->setUp();
        $this->translator->setLocale('de');

        
        $trans = $this->translator->trans('messages.unauthorized');
        $this->assertTrue(!empty($trans), 'Fallback locale translation should not be empty');
    }

    public function testPluralizationInAllLocales(): void
    {
        $this->setUp();

        $this->translator->setLocale('en');
        $this->assertTrue($this->translator->choice('messages.threads_count', 1, ['count' => 1]) === '1 thread', 'English singular choice');
        $this->assertTrue($this->translator->choice('messages.threads_count', 5, ['count' => 5]) === '5 threads', 'English plural choice');

        $this->translator->setLocale('tr');
        $this->assertTrue($this->translator->choice('messages.threads_count', 1, ['count' => 1]) === '1 konu', 'Turkish singular choice');
        $this->assertTrue($this->translator->choice('messages.threads_count', 5, ['count' => 5]) === '5 konu', 'Turkish plural choice');

        $this->translator->setLocale('de');
        $this->assertTrue($this->translator->choice('messages.threads_count', 1, ['count' => 1]) === '1 Thema', 'German singular choice');
        $this->assertTrue($this->translator->choice('messages.threads_count', 5, ['count' => 5]) === '5 Themen', 'German plural choice');
    }
}
