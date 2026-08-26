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
}
