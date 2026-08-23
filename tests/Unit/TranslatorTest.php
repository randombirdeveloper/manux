<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\I18n\Translator;

class TranslatorTest extends TestCase
{
    private Translator $translator;

    public function setUp(): void
    {
        $this->translator = new Translator('en', 'en', __DIR__ . '/../../lang');
    }

    public function testTranslatesEnglishKey(): void
    {
        $text = $this->translator->trans('messages.framework_active');
        $this->assertEquals('Enterprise Forum Framework Active', $text);
    }

    public function testTranslatesTurkishKey(): void
    {
        $this->translator->setLocale('tr');
        $text = $this->translator->trans('messages.framework_active');
        $this->assertEquals('Kurumsal Forum Framework Aktif', $text);
    }

    public function testPlaceholderReplacements(): void
    {
        $text = $this->translator->trans('messages.welcome', ['app_name' => 'ForumApp']);
        $this->assertEquals('Welcome to ForumApp', $text);

        $this->translator->setLocale('tr');
        $textTr = $this->translator->trans('messages.welcome', ['app_name' => 'ForumApp']);
        $this->assertEquals('ForumApp uygulamasına hoş geldiniz', $textTr);
    }

    public function testNestedDotNotationTranslation(): void
    {
        $text = $this->translator->trans('messages.error.not_found');
        $this->assertEquals('Resource not found', $text);

        $this->translator->setLocale('tr');
        $textTr = $this->translator->trans('messages.error.not_found');
        $this->assertEquals('Kaynak bulunamadı', $textTr);
    }

    public function testFallbackLocaleWhenKeyMissingInTargetLocale(): void
    {
        $this->translator->setLocale('fr'); // French locale not created yet
        $this->translator->setFallbackLocale('en');

        $text = $this->translator->trans('messages.framework_active');
        $this->assertEquals('Enterprise Forum Framework Active', $text);
    }


    public function testReturnsKeyIfTranslationNotFoundInAnyLocale(): void
    {
        $text = $this->translator->trans('non_existent_file.unknown_key');
        $this->assertEquals('non_existent_file.unknown_key', $text);
    }
}
