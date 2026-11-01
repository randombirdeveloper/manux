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
        $this->assertStringContainsString('Manux', $text);
    }

    public function testTranslatesTurkishKey(): void
    {
        $this->translator->setLocale('tr');
        $text = $this->translator->trans('messages.framework_active');
        $this->assertStringContainsString('Manux', $text);
    }

    public function testPlaceholderReplacements(): void
    {
        $text = $this->translator->trans('messages.welcome', ['app_name' => 'ForumApp']);
        $this->assertStringContainsString('ForumApp', $text);

        $this->translator->setLocale('tr');
        $textTr = $this->translator->trans('messages.welcome', ['app_name' => 'ForumApp']);
        $this->assertStringContainsString('ForumApp', $textTr);
    }

    public function testNestedDotNotationTranslation(): void
    {
        $text = $this->translator->trans('messages.error.not_found');
        $this->assertNotEmpty($text);

        $this->translator->setLocale('tr');
        $textTr = $this->translator->trans('messages.error.not_found');
        $this->assertNotEmpty($textTr);
    }

    public function testFallbackLocaleWhenKeyMissingInTargetLocale(): void
    {
        $this->translator->setLocale('fr');
        $this->translator->setFallbackLocale('en');

        $text = $this->translator->trans('messages.framework_active');
        $this->assertStringContainsString('Manux', $text);
    }

    public function testReturnsKeyIfTranslationNotFoundInAnyLocale(): void
    {
        $text = $this->translator->trans('non_existent_file.unknown_key');
        $this->assertEquals('non_existent_file.unknown_key', $text);
    }

    public function testHasMethodChecksTranslationKeyExistence(): void
    {
        $this->assertTrue($this->translator->has('messages.framework_active'));
        $this->assertFalse($this->translator->has('non_existent_file.unknown_key'));
    }

    public function testPluralizationAndMultilingualSupport(): void
    {
        $enTranslator = new Translator('en', 'en');
        $this->assertStringContainsString('No threads', $enTranslator->choice('messages.threads_count', 0));
        $this->assertSame('1 thread', $enTranslator->choice('messages.threads_count', 1, ['count' => 1]));
        $this->assertSame('5 threads', $enTranslator->choice('messages.threads_count', 5, ['count' => 5]));
        $this->assertSame('The email field is required.', $enTranslator->trans('validation.required', ['field' => 'email']));

        $trTranslator = new Translator('tr', 'en');
        $this->assertSame('1 konu', $trTranslator->choice('messages.threads_count', 1, ['count' => 1]));
        $this->assertSame('5 konu', $trTranslator->choice('messages.threads_count', 5, ['count' => 5]));
        $this->assertSame('eposta alanı zorunludur.', $trTranslator->trans('validation.required', ['field' => 'eposta']));

        $deTranslator = new Translator('de', 'en');
        $this->assertSame('Willkommen bei ForumApp', $deTranslator->trans('messages.welcome', ['app_name' => 'ForumApp']));
        $this->assertSame('1 Thema', $deTranslator->choice('messages.threads_count', 1, ['count' => 1]));
        $this->assertSame('5 Themen', $deTranslator->choice('messages.threads_count', 5, ['count' => 5]));
        $this->assertSame('Das Feld E-Mail ist erforderlich.', $deTranslator->trans('validation.required', ['field' => 'E-Mail']));
    }
}
